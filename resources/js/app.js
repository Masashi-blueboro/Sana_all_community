import './bootstrap';
import './search-suggest';
import './message-calls';
import './account-discovery';
import { Dropdown, Modal } from 'bootstrap';

document.querySelectorAll('[data-bs-toggle="dropdown"]').forEach((toggle) => {
    toggle.setAttribute('data-bs-display', 'static');
    Dropdown.getOrCreateInstance(toggle, { display: 'static' });
});

/* Shift an opened menu horizontally so it stays inside the viewport. */
document.addEventListener('shown.bs.dropdown', (event) => {
    const menu = event.target.parentElement?.querySelector('.dropdown-menu');

    if (!menu) {
        return;
    }

    const edgeGap = 8;
    menu.style.marginLeft = '';

    const rect = menu.getBoundingClientRect();
    let shift = 0;

    if (rect.right > window.innerWidth - edgeGap) {
        shift = window.innerWidth - edgeGap - rect.right;
    }

    if (rect.left + shift < edgeGap) {
        shift = edgeGap - rect.left;
    }

    if (shift) {
        menu.style.marginLeft = `${shift}px`;
    }
});

const confirmationModalElement = document.querySelector('#action-confirmation-modal');
const confirmationMessage = document.querySelector('#action-confirmation-message');
const confirmationSubmit = document.querySelector('#action-confirmation-submit');

if (confirmationModalElement && confirmationMessage && confirmationSubmit) {
    const confirmationModal = new Modal(confirmationModalElement);
    let pendingForm = null;
    let confirmedForm = null;

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-confirm]');
        if (!form) {
            return;
        }

        if (confirmedForm === form) {
            confirmedForm = null;
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        pendingForm = form;
        const confirmMessage = form.dataset.confirmMessage || confirmationSubmit.dataset.continueLabel || 'Continue';
        const isDeleteAction = Boolean(form.dataset.confirmAction)
            || /\b(delete|remove)\b/i.test(confirmMessage);
        const deleteLabel = confirmationSubmit.dataset.deleteLabel || form.dataset.confirmAction || 'Delete';
        const continueLabel = confirmationSubmit.dataset.continueLabel || 'Continue';
        confirmationMessage.textContent = confirmMessage;
        confirmationSubmit.textContent = isDeleteAction ? (form.dataset.confirmAction || deleteLabel) : continueLabel;
        confirmationSubmit.classList.toggle('btn-danger', isDeleteAction);
        confirmationSubmit.classList.toggle('btn-primary', !isDeleteAction);
        confirmationModal.show();
    }, true);

    confirmationSubmit.addEventListener('click', () => {
        if (!pendingForm) {
            return;
        }

        const form = pendingForm;
        pendingForm = null;
        if (!form.reportValidity()) {
            return;
        }

        confirmedForm = form;
        confirmationModal.hide();
        form.requestSubmit();
    });
}

document.addEventListener('show.bs.modal', async (event) => {
    const modal = event.target;
    if (!(modal instanceof HTMLElement)) {
        return;
    }

    const translationUrl = modal.dataset.policyTranslationUrl;
    const body = modal.querySelector('.modal-body');
    if (
        !translationUrl
        || !body
        || modal.dataset.policyTranslationLoaded === 'true'
        || modal.dataset.policyTranslationPending === 'true'
    ) {
        return;
    }

    body.querySelector('.policy-translation-notice')?.remove();
    const originalNodes = Array.from(body.childNodes, (node) => node.cloneNode(true));
    const requestBody = modal.dataset.policySourceStored === 'true'
        ? {}
        : { source: body.innerText || body.textContent || '' };
    modal.dataset.policyTranslationPending = 'true';
    const loading = document.createElement('p');
    loading.className = 'text-muted';
    loading.setAttribute('role', 'status');
    loading.textContent = modal.dataset.policyTranslationLoading || 'Translating...';
    body.replaceChildren(loading);

    try {
        const response = await fetch(translationUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(requestBody),
        });
        const data = await response.json();
        if (!response.ok) {
            throw new Error(data.message || modal.dataset.policyTranslationError || 'Translation is unavailable right now.');
        }

        const policyText = document.createElement('p');
        policyText.style.whiteSpace = 'pre-line';
        policyText.textContent = data.translation;
        body.replaceChildren(policyText);
        modal.dataset.policyTranslationLoaded = 'true';
    } catch (error) {
        body.replaceChildren(...originalNodes);
        const notice = document.createElement('p');
        notice.className = 'alert alert-warning policy-translation-notice';
        notice.setAttribute('role', 'status');
        notice.textContent = error instanceof Error
            ? error.message
            : modal.dataset.policyTranslationError || 'Translation is unavailable right now.';
        body.prepend(notice);
    } finally {
        delete modal.dataset.policyTranslationPending;
    }
});

const chatPanel = document.querySelector('#message-chat-panel');
const chatTitle = document.querySelector('#message-chat-title');
const chatStatus = document.querySelector('#message-chat-status');
const chatList = document.querySelector('#message-chat-list');
const chatForm = document.querySelector('#message-chat-form');
const chatInput = document.querySelector('#message-chat-input');
const chatFiles = document.querySelector('#message-chat-files');
const chatFilesList = document.querySelector('#message-chat-files-list');
const chatFilesEmpty = document.querySelector('[data-message-chat-files-empty]');
const attachmentInput = document.querySelector('#message-chat-attachment-input');
const attachmentPreview = document.querySelector('[data-message-attachment-preview]');
const attachmentName = document.querySelector('[data-message-attachment-name]');

if (
    chatPanel && chatTitle && chatStatus && chatList && chatForm && chatInput
    && chatFiles && chatFilesList && chatFilesEmpty && attachmentInput && attachmentPreview && attachmentName
) {
    let activeRequest = 0;
    let dragState = null;
    const chatStateKey = 'sana-open-message-chat';
    const currentUserId = chatPanel.dataset.userId;
    const fullscreenClass = 'message-chat-panel--fullscreen';
    const fullscreenButton = chatPanel.querySelector('[data-message-chat-fullscreen]');
    const callButtons = chatPanel.querySelectorAll('[data-message-call-start]');
    const attachmentButton = chatPanel.querySelector('[data-message-attachment-trigger]');
    const removeAttachmentButton = chatPanel.querySelector('[data-message-attachment-remove]');
    const chatViewTabs = chatPanel.querySelector('[data-message-chat-view-tabs]');
    const textMeasureContext = document.createElement('canvas').getContext('2d');
    let fullscreenWidthFrame = null;
    const setChatView = (view) => {
        const showFiles = view === 'files';
        chatList.hidden = showFiles;
        chatForm.hidden = showFiles;
        chatFiles.hidden = !showFiles;
        chatPanel.dataset.view = showFiles ? 'files' : 'chat';
        chatViewTabs?.querySelectorAll('[data-message-chat-view]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.messageChatView === chatPanel.dataset.view));
        });
    };
    const updateEmptyFilesState = () => {
        chatFilesEmpty.hidden = chatFilesList.childElementCount > 0;
    };
    const resetAttachmentSelection = () => {
        attachmentInput.value = '';
        attachmentName.textContent = '';
        attachmentPreview.hidden = true;
    };
    const setCallButtonsEnabled = (enabled) => {
        callButtons.forEach((button) => {
            button.disabled = !enabled;
        });
        if (attachmentButton) {
            attachmentButton.disabled = !enabled;
        }
    };
    const updateFullscreenWidth = () => {
        if (!chatPanel.classList.contains(fullscreenClass) || window.innerWidth <= 767.98) {
            if (fullscreenWidthFrame !== null) {
                window.cancelAnimationFrame(fullscreenWidthFrame);
                fullscreenWidthFrame = null;
            }
            chatPanel.style.removeProperty('--message-chat-fullscreen-width');
            return;
        }

        if (fullscreenWidthFrame !== null) {
            window.cancelAnimationFrame(fullscreenWidthFrame);
        }

        fullscreenWidthFrame = window.requestAnimationFrame(() => {
            fullscreenWidthFrame = null;
            if (!chatPanel.classList.contains(fullscreenClass) || window.innerWidth <= 767.98) {
                return;
            }

            const availableWidth = Math.min(1400, window.innerWidth - 48);
            const minimumWidth = Math.min(640, availableWidth);
            const textElements = chatList.querySelectorAll(
                '.message-chat-item p:not([hidden]), .message-chat-item textarea, .message-chat-sender, .message-chat-item time',
            );
            const measureTextWidth = (content, element) => {
                const style = window.getComputedStyle(element);
                const fontSize = Number.parseFloat(style.fontSize) || 16;
                if (textMeasureContext) {
                    textMeasureContext.font = `${style.fontStyle} ${style.fontWeight} ${style.fontSize} ${style.fontFamily}`;
                }

                return content.split(/\r?\n/).reduce((widestLine, line) => {
                    const lineWidth = textMeasureContext
                        ? textMeasureContext.measureText(line).width
                        : Array.from(line).length * fontSize * 0.6;
                    return Math.max(widestLine, lineWidth);
                }, 0);
            };
            let widestText = measureTextWidth(chatTitle.textContent, chatTitle);

            for (const element of textElements) {
                const content = 'value' in element ? element.value : element.textContent;
                widestText = Math.max(widestText, measureTextWidth(content, element));
            }

            const desiredWidth = Math.ceil(widestText + 96);
            const width = Math.min(availableWidth, Math.max(minimumWidth, desiredWidth));
            chatPanel.style.setProperty('--message-chat-fullscreen-width', `${width}px`);
        });
    };
    const clearStoredConversation = () => {
        try {
            localStorage.removeItem(chatStateKey);
        } catch (error) {
            console.warn('Unable to clear the saved conversation:', error);
        }
    };
    const storeConversation = (conversation) => {
        try {
            localStorage.setItem(chatStateKey, JSON.stringify({
                userId: currentUserId,
                url: conversation.url,
                sendUrl: conversation.sendUrl,
                name: conversation.name,
                fullscreen: chatPanel.classList.contains(fullscreenClass),
            }));
        } catch (error) {
            console.warn('Unable to save the open conversation:', error);
        }
    };
    const setChatFullscreen = (enabled, persist = true) => {
        const fullscreen = enabled && window.innerWidth > 767.98;
        chatPanel.classList.toggle(fullscreenClass, fullscreen);
        chatPanel.style.left = '';
        chatPanel.style.top = '';
        chatPanel.style.right = '';
        chatPanel.style.bottom = '';
        updateFullscreenWidth();

        if (fullscreenButton) {
            const label = fullscreen
                ? fullscreenButton.dataset.exitLabel
                : fullscreenButton.dataset.enterLabel;
            fullscreenButton.setAttribute('aria-pressed', String(fullscreen));
            fullscreenButton.setAttribute('aria-label', label);
            fullscreenButton.title = label;
            const icon = fullscreenButton.querySelector('i');
            icon?.classList.toggle('fa-expand', !fullscreen);
            icon?.classList.toggle('fa-compress', fullscreen);
        }

        if (!persist) {
            return;
        }

        try {
            const savedConversation = JSON.parse(localStorage.getItem(chatStateKey) || 'null');
            if (savedConversation?.userId === currentUserId) {
                localStorage.setItem(chatStateKey, JSON.stringify({
                    ...savedConversation,
                    fullscreen,
                }));
            }
        } catch (error) {
            console.warn('Unable to save the conversation display mode:', error);
        }
    };
    const closeConversation = () => {
        activeRequest += 1;
        clearStoredConversation();
        setChatFullscreen(false, false);
        chatPanel.hidden = true;
        chatPanel.dataset.participantId = '';
        chatPanel.dataset.participantName = '';
        setCallButtonsEnabled(false);
        resetAttachmentSelection();
        setChatView('chat');
        window.dispatchEvent(new CustomEvent('sana:message-conversation-closed'));
    };

    fullscreenButton?.addEventListener('click', () => {
        setChatFullscreen(!chatPanel.classList.contains(fullscreenClass));
    });
    chatPanel.querySelector('[data-close-message-chat]')?.addEventListener('click', closeConversation);

    const chatHeader = chatPanel.querySelector('.message-chat-header');
    const keepPanelInViewport = (left, top) => {
        const maxLeft = Math.max(8, window.innerWidth - chatPanel.offsetWidth - 8);
        const maxTop = Math.max(8, window.innerHeight - chatPanel.offsetHeight - 8);
        return {
            left: Math.min(Math.max(8, left), maxLeft),
            top: Math.min(Math.max(8, top), maxTop),
        };
    };

    if (chatHeader) {
        chatHeader.addEventListener('pointerdown', (event) => {
            if (
                event.button !== 0
                || event.target.closest('button')
                || chatPanel.classList.contains(fullscreenClass)
                || chatPanel.classList.contains('message-chat-panel--call-docked')
            ) {
                return;
            }

            const bounds = chatPanel.getBoundingClientRect();
            dragState = {
                offsetX: event.clientX - bounds.left,
                offsetY: event.clientY - bounds.top,
            };
            chatPanel.style.left = `${bounds.left}px`;
            chatPanel.style.top = `${bounds.top}px`;
            chatPanel.style.right = 'auto';
            chatPanel.style.bottom = 'auto';
            chatHeader.setPointerCapture(event.pointerId);
        });

        chatHeader.addEventListener('pointermove', (event) => {
            if (!dragState) {
                return;
            }

            const position = keepPanelInViewport(
                event.clientX - dragState.offsetX,
                event.clientY - dragState.offsetY,
            );
            chatPanel.style.left = `${position.left}px`;
            chatPanel.style.top = `${position.top}px`;
        });

        const stopDragging = (event) => {
            if (!dragState) {
                return;
            }

            dragState = null;
            if (chatHeader.hasPointerCapture(event.pointerId)) {
                chatHeader.releasePointerCapture(event.pointerId);
            }
        };

        chatHeader.addEventListener('pointerup', stopDragging);
        chatHeader.addEventListener('pointercancel', stopDragging);
    }

    window.addEventListener('resize', () => {
        updateFullscreenWidth();

        if (chatPanel.classList.contains(fullscreenClass)) {
            return;
        }

        if (chatPanel.hidden || chatPanel.style.left === '') {
            return;
        }

        const bounds = chatPanel.getBoundingClientRect();
        const position = keepPanelInViewport(bounds.left, bounds.top);
        chatPanel.style.left = `${position.left}px`;
        chatPanel.style.top = `${position.top}px`;
    });

    const requestHeaders = {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        'X-Requested-With': 'XMLHttpRequest',
    };

    const openConversation = async (url, sendUrl, name, sourceButton = null, persist = true) => {
        const requestId = ++activeRequest;
        const conversationName = name || 'Conversation';
        chatPanel.hidden = false;
        chatPanel.dataset.participantId = '';
        chatPanel.dataset.participantName = '';
        setCallButtonsEnabled(false);
        chatTitle.textContent = conversationName;
        chatStatus.textContent = 'Loading messages...';
        chatList.replaceChildren();
        chatFilesList.replaceChildren();
        updateEmptyFilesState();
        resetAttachmentSelection();
        setChatView('chat');
        updateFullscreenWidth();
        chatForm.dataset.conversationUrl = url;
        chatForm.dataset.sendUrl = sendUrl;
        chatInput.disabled = false;
        chatForm.querySelector('button[type="submit"]').disabled = false;

        if (persist) {
            storeConversation({ url, sendUrl, name: conversationName });
        }

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error('Unable to load conversation');
            }

            const conversation = await response.json();
            sourceButton?.classList.remove('dropdown-item--unread', 'fw-semibold', 'unread-row');
            const unreadBadge = document.querySelector('#unread-messages-badge');
            if (unreadBadge && Number.isInteger(conversation.read_count)) {
                const currentCount = Number.parseInt(unreadBadge.textContent, 10) || 0;
                const remainingCount = Math.max(0, currentCount - conversation.read_count);
                unreadBadge.textContent = remainingCount;
                unreadBadge.hidden = remainingCount < 1;
            } else if (unreadBadge && Number.isInteger(conversation.unread_count)) {
                unreadBadge.textContent = conversation.unread_count;
                unreadBadge.hidden = conversation.unread_count < 1;
            }

            if (requestId !== activeRequest) {
                return;
            }

            chatTitle.textContent = conversation.participant.name || chatTitle.textContent;
            chatPanel.dataset.participantId = conversation.participant.id || '';
            chatPanel.dataset.participantName = conversation.participant.name || chatTitle.textContent;
            chatStatus.textContent = conversation.messages.length ? '' : 'No messages in this conversation.';
            chatInput.disabled = !conversation.can_send;
            chatForm.querySelector('button[type="submit"]').disabled = !conversation.can_send;
            setCallButtonsEnabled(conversation.can_call === true);
            if (!conversation.can_send) {
                chatStatus.textContent = 'Messaging is unavailable because one of you blocked the other.';
            }

            for (const message of conversation.messages) {
                appendMessage(message);
            }
        } catch {
            if (requestId === activeRequest) {
                chatPanel.dataset.participantId = '';
                chatPanel.dataset.participantName = '';
                setCallButtonsEnabled(false);
                chatStatus.textContent = 'Could not load messages.';
            }
        }
    };

    window.addEventListener('sana:open-message-conversation', (event) => {
        const detail = event.detail;
        if (
            !detail
            || typeof detail.url !== 'string'
            || typeof detail.sendUrl !== 'string'
        ) {
            return;
        }

        const conversationUrl = new URL(detail.url, window.location.origin);
        const sendUrl = new URL(detail.sendUrl, window.location.origin);
        if (conversationUrl.origin !== window.location.origin || sendUrl.origin !== window.location.origin) {
            return;
        }

        void openConversation(conversationUrl.href, sendUrl.href, detail.name || 'Conversation');
    });

    window.addEventListener('sana:message-call-log-updated', (event) => {
        const participantId = event.detail?.participantId;
        if (
            chatPanel.hidden
            || !participantId
            || String(chatPanel.dataset.participantId) !== String(participantId)
            || !chatForm.dataset.conversationUrl
        ) {
            return;
        }

        void openConversation(
            chatForm.dataset.conversationUrl,
            chatForm.dataset.sendUrl,
            chatPanel.dataset.participantName,
            null,
            false,
        );
    });

    attachmentButton?.addEventListener('click', () => attachmentInput.click());
    attachmentInput.addEventListener('change', () => {
        const file = attachmentInput.files?.[0];
        if (!file) {
            resetAttachmentSelection();
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            chatStatus.textContent = chatPanel.dataset.fileTooLargeLabel;
            resetAttachmentSelection();
            return;
        }

        attachmentName.textContent = file.name;
        attachmentPreview.hidden = false;
        chatStatus.textContent = '';
    });
    removeAttachmentButton?.addEventListener('click', resetAttachmentSelection);

    const appendMessage = (message) => {
        if (message.call_event) {
            const item = document.createElement('li');
            item.className = 'message-chat-item message-chat-item--call-event';
            item.dataset.messageId = message.id;

            const eventLabels = {
                started: chatPanel.dataset.callStartedLabel,
                ended: chatPanel.dataset.callEndedLabel,
                failed: chatPanel.dataset.callFailedLabel,
            };
            const mediaLabel = message.call_media_type === 'video'
                ? chatPanel.dataset.videoCallLabel
                : chatPanel.dataset.voiceCallLabel;
            const body = document.createElement('p');
            body.textContent = eventLabels[message.call_event] && mediaLabel
                ? `${eventLabels[message.call_event]}: ${mediaLabel}`
                : message.body || '';
            item.append(body);

            if (message.sent_at) {
                const time = document.createElement('time');
                time.textContent = message.sent_at;
                if (message.datetime) {
                    time.dateTime = message.datetime;
                }
                item.append(time);
            }

            chatList.append(item);
            chatList.scrollTop = chatList.scrollHeight;
            updateFullscreenWidth();
            return;
        }

        const item = document.createElement('li');
        item.dataset.messageId = message.id;
        item.dataset.updateUrl = message.update_url;
        item.dataset.deleteUrl = message.delete_url;
        item.className = message.is_mine
            ? 'message-chat-item message-chat-item--mine'
            : 'message-chat-item';
        const bubble = document.createElement('div');
        bubble.className = 'message-chat-bubble';
        const sender = message.sender || {};
        const senderName = sender.username || sender.name || 'Unknown user';
        const senderHeader = document.createElement('div');
        senderHeader.className = 'message-chat-sender';

        const avatar = document.createElement(sender.profile_url ? 'a' : 'span');
        avatar.className = 'message-chat-avatar';
        if (sender.profile_url) {
            avatar.href = sender.profile_url;
            avatar.setAttribute('aria-label', `${chatPanel.dataset.profileLabel || 'View profile'}: ${senderName}`);
        }
        if (sender.avatar) {
            const image = document.createElement('img');
            image.src = sender.avatar;
            image.alt = `${senderName} avatar`;
            avatar.append(image);
        } else {
            avatar.textContent = Array.from(sender.name || senderName)[0]?.toLocaleUpperCase() || '?';
        }

        const username = document.createElement('span');
        username.textContent = senderName;
        senderHeader.append(avatar, username);
        bubble.append(senderHeader);

        if (message.body) {
            const body = document.createElement('p');
            body.textContent = message.body;
            bubble.append(body);

            const translation = document.createElement('p');
            translation.className = 'message-chat-translation';
            translation.hidden = true;
            bubble.append(translation);
        }

        if (message.attachment) {
            const attachment = message.attachment;
            const attachmentCard = document.createElement('div');
            attachmentCard.className = 'message-chat-attachment';

            if (attachment.is_image && attachment.preview_url) {
                const previewLink = document.createElement('a');
                previewLink.className = 'message-chat-attachment-preview-link';
                previewLink.href = attachment.preview_url;
                previewLink.target = '_blank';
                previewLink.rel = 'noopener';
                const previewImage = document.createElement('img');
                previewImage.src = attachment.preview_url;
                previewImage.alt = attachment.name;
                previewImage.loading = 'lazy';
                previewImage.decoding = 'async';
                previewImage.fetchPriority = 'low';
                previewLink.append(previewImage);
                attachmentCard.append(previewLink);
            }

            const attachmentInfo = document.createElement('div');
            attachmentInfo.className = 'message-chat-attachment-info';
            const fileName = document.createElement('span');
            fileName.className = 'message-chat-attachment-name';
            fileName.textContent = attachment.name;
            attachmentInfo.append(fileName);
            attachmentCard.append(attachmentInfo);
            bubble.append(attachmentCard);

            const sharedFile = document.createElement('li');
            sharedFile.className = 'message-chat-file';
            sharedFile.dataset.messageId = message.id;
            const sharedFileLink = document.createElement('a');
            sharedFileLink.href = attachment.download_url;
            sharedFileLink.download = '';
            const sharedFileIcon = document.createElement('i');
            sharedFileIcon.className = attachment.is_image ? 'fa-regular fa-image' : 'fa-regular fa-file-lines';
            sharedFileIcon.setAttribute('aria-hidden', 'true');
            const sharedFileName = document.createElement('span');
            sharedFileName.className = 'message-chat-file-name';
            sharedFileName.textContent = attachment.name;
            const sharedFileDownload = document.createElement('span');
            sharedFileDownload.className = 'message-chat-file-download';
            sharedFileDownload.textContent = chatPanel.dataset.downloadLabel;
            sharedFileLink.append(sharedFileIcon, sharedFileName, sharedFileDownload);
            sharedFile.append(sharedFileLink);
            chatFilesList.append(sharedFile);
            updateEmptyFilesState();
        }

        if (message.sent_at) {
            const time = document.createElement('time');
            time.textContent = message.sent_at;
            if (message.datetime) {
                time.dateTime = message.datetime;
            }
            bubble.append(time);
        }

        item.append(bubble);

        if (message.body || message.attachment) {
            const actions = document.createElement('div');
            actions.className = 'message-chat-actions';
            if (message.body) {
                const translateButton = document.createElement('button');
                translateButton.type = 'button';
                translateButton.dataset.messageAction = 'translate';
                translateButton.dataset.translateUrl = message.translate_url;
                translateButton.setAttribute('aria-label', chatPanel.dataset.translateLabel);
                translateButton.title = chatPanel.dataset.translateLabel;
                translateButton.innerHTML = '<i class="fa-solid fa-language" aria-hidden="true"></i>';
                actions.append(translateButton);
            }

            if (message.is_mine) {
                if (message.body) {
                    const editButton = document.createElement('button');
                    editButton.type = 'button';
                    editButton.dataset.messageAction = 'edit';
                    editButton.setAttribute('aria-label', 'Edit message');
                    editButton.title = 'Edit message';
                    editButton.innerHTML = '<i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>';
                    actions.append(editButton);
                }

                const deleteButton = document.createElement('button');
                deleteButton.type = 'button';
                deleteButton.dataset.messageAction = 'delete';
                deleteButton.setAttribute('aria-label', 'Delete message');
                deleteButton.title = 'Delete message';
                deleteButton.innerHTML = '<i class="fa-solid fa-trash" aria-hidden="true"></i>';
                actions.append(deleteButton);
            }

            if (message.attachment) {
                const downloadButton = document.createElement('a');
                downloadButton.className = 'message-chat-download';
                downloadButton.href = message.attachment.download_url;
                downloadButton.download = '';
                downloadButton.setAttribute('aria-label', `${chatPanel.dataset.downloadLabel}: ${message.attachment.name}`);
                downloadButton.title = chatPanel.dataset.downloadLabel;
                downloadButton.innerHTML = '<i class="fa-solid fa-download" aria-hidden="true"></i>';
                actions.append(downloadButton);
            }

            bubble.append(actions);
        }

        chatList.append(item);
        chatList.scrollTop = chatList.scrollHeight;
        updateFullscreenWidth();
    };

    const replaceMessage = (item, message) => {
        const currentScroll = chatList.scrollTop;
        const fileItem = [...chatFilesList.children].find((entry) => entry.dataset.messageId === item.dataset.messageId);
        fileItem?.remove();
        updateEmptyFilesState();
        item.remove();
        appendMessage(message);
        chatList.scrollTop = currentScroll;
    };

    const mirrorTranslationForm = document.querySelector('#mirror-translation-form');
    if (mirrorTranslationForm) {
        const sourceText = mirrorTranslationForm.querySelector('#mirror-source-text');
        const resultText = mirrorTranslationForm.querySelector('#mirror-result');
        const status = mirrorTranslationForm.querySelector('#mirror-translation-status');
        const count = mirrorTranslationForm.querySelector('#mirror-character-count');
        const submit = mirrorTranslationForm.querySelector('button[type="submit"]');

        sourceText.addEventListener('input', () => {
            count.textContent = sourceText.value.length;
        });

        mirrorTranslationForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            submit.disabled = true;
            status.textContent = 'Translating...';
            resultText.value = '';

            try {
                const response = await fetch(mirrorTranslationForm.action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        text: sourceText.value,
                        source: mirrorTranslationForm.querySelector('[name="source"]').value,
                        target: mirrorTranslationForm.querySelector('[name="target"]').value,
                    }),
                });
                const data = await response.json();
                if (!response.ok) {
                    throw new Error(data.message || mirrorTranslationForm.dataset.error);
                }
                resultText.value = data.translation;
                status.textContent = '';
            } catch (error) {
                status.textContent = error.message || mirrorTranslationForm.dataset.error;
            } finally {
                submit.disabled = false;
            }
        });
    }

    document.addEventListener('click', async (event) => {
        if (event.target.closest('form')) {
            return;
        }

        const openButton = event.target.closest('[data-message-chat-url]');

        if (openButton) {
            void openConversation(
                openButton.dataset.messageChatUrl,
                openButton.dataset.messageChatSendUrl,
                openButton.dataset.messageChatName,
                openButton,
            );
            return;
        }

        const viewButton = event.target.closest('[data-message-chat-view]');
        if (viewButton) {
            setChatView(viewButton.dataset.messageChatView);
            return;
        }

        const translateButton = event.target.closest('[data-message-action="translate"]');
        if (translateButton) {
            const item = translateButton.closest('.message-chat-item');
            const result = item?.querySelector('.message-chat-translation');
            if (!item || !result || translateButton.disabled) {
                return;
            }

            translateButton.disabled = true;
            chatStatus.textContent = chatPanel.dataset.translationLoading;
            try {
                const response = await fetch(translateButton.dataset.translateUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: requestHeaders,
                });
                const data = await response.json();
                if (!response.ok) {
                    throw new Error(data.message || chatPanel.dataset.translationError);
                }
                result.textContent = data.translation;
                result.hidden = false;
                updateFullscreenWidth();
                chatStatus.textContent = '';
            } catch (error) {
                chatStatus.textContent = error.message || chatPanel.dataset.translationError;
            } finally {
                translateButton.disabled = false;
            }
            return;
        }

        const actionButton = event.target.closest('[data-message-action="edit"], [data-message-action="delete"]');
        if (actionButton) {
            const item = actionButton.closest('.message-chat-item');
            if (!item) {
                return;
            }

            const message = actionButton.dataset.messageAction === 'edit'
                ? 'edit'
                : 'delete';
            const messageId = item.dataset.messageId;
            const messageData = item.dataset;

            if (message === 'delete') {
                if (!window.confirm('Delete this message?')) {
                    return;
                }

                actionButton.disabled = true;
                try {
                    const response = await fetch(messageData.deleteUrl, {
                        method: 'DELETE',
                        credentials: 'same-origin',
                        headers: requestHeaders,
                    });
                    const result = await response.json();
                    if (!response.ok) {
                        throw new Error(result.message || 'Could not delete message.');
                    }
                    const fileItem = [...chatFilesList.children].find((entry) => entry.dataset.messageId === item.dataset.messageId);
                    fileItem?.remove();
                    updateEmptyFilesState();
                    item.remove();
                    updateFullscreenWidth();
                } catch (error) {
                    actionButton.disabled = false;
                    chatStatus.textContent = error.message || 'Could not delete message.';
                }
                return;
            }

            const body = item.querySelector('p');
            const editor = document.createElement('textarea');
            editor.className = 'form-control message-chat-edit';
            editor.value = body.textContent;
            body.replaceWith(editor);
            editor.addEventListener('input', updateFullscreenWidth);
            updateFullscreenWidth();
            actionButton.setAttribute('aria-label', 'Save message');
            actionButton.title = 'Save message';
            actionButton.innerHTML = '<i class="fa-solid fa-check" aria-hidden="true"></i>';
            actionButton.dataset.messageAction = 'save';
            const cancelButton = item.querySelector('[data-message-action="delete"]');
            cancelButton.setAttribute('aria-label', 'Cancel editing');
            cancelButton.title = 'Cancel editing';
            cancelButton.innerHTML = '<i class="fa-solid fa-xmark" aria-hidden="true"></i>';
            cancelButton.dataset.messageAction = 'cancel';
            editor.focus();
            return;
        }

        const saveButton = event.target.closest('[data-message-action="save"]');
        if (saveButton) {
            const item = saveButton.closest('.message-chat-item');
            const editor = item?.querySelector('.message-chat-edit');
            const messageText = editor?.value.trim();
            if (!item || !editor || !messageText) {
                return;
            }

            saveButton.disabled = true;
            try {
                const response = await fetch(item.dataset.updateUrl, {
                    method: 'PATCH',
                    credentials: 'same-origin',
                    headers: requestHeaders,
                    body: JSON.stringify({ message: messageText }),
                });
                const result = await response.json();
                if (!response.ok) {
                    throw new Error(result.message || 'Could not update message.');
                }
                replaceMessage(item, result.message);
            } catch (error) {
                saveButton.disabled = false;
                chatStatus.textContent = error.message || 'Could not update message.';
            }
            return;
        }

        const cancelButton = event.target.closest('[data-message-action="cancel"]');
        if (cancelButton) {
            const item = cancelButton.closest('.message-chat-item');
            const editor = item?.querySelector('.message-chat-edit');
            if (!item || !editor) {
                return;
            }
            const body = document.createElement('p');
            body.textContent = editor.defaultValue;
            editor.replaceWith(body);
            updateFullscreenWidth();
            cancelButton.setAttribute('aria-label', 'Delete message');
            cancelButton.title = 'Delete message';
            cancelButton.innerHTML = '<i class="fa-solid fa-trash" aria-hidden="true"></i>';
            cancelButton.dataset.messageAction = 'delete';
            const editButton = item.querySelector('[data-message-action="save"]');
            editButton.setAttribute('aria-label', 'Edit message');
            editButton.title = 'Edit message';
            editButton.innerHTML = '<i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>';
            editButton.dataset.messageAction = 'edit';
            return;
        }

    });

    chatForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const message = chatInput.value.trim();
        const file = attachmentInput.files?.[0];
        if (!message && !file) {
            chatStatus.textContent = chatPanel.dataset.messageOrFileRequiredLabel;
            return;
        }
        if (!chatForm.dataset.sendUrl || chatInput.disabled) {
            return;
        }

        const submitButton = chatForm.querySelector('button[type="submit"]');
        submitButton.disabled = true;
        chatStatus.textContent = 'Sending...';

        try {
            const formData = new FormData();
            formData.set('message', message);
            if (file) {
                formData.set('file', file);
            }

            const response = await fetch(chatForm.dataset.sendUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
            });
            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || 'Could not send message.');
            }

            appendMessage(result.message);
            chatInput.value = '';
            resetAttachmentSelection();
            chatStatus.textContent = '';
        } catch (error) {
            chatStatus.textContent = error.message || 'Could not send message.';
        } finally {
            submitButton.disabled = chatInput.disabled;
            chatInput.focus();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.target.matches('.message-list-row') && ['Enter', ' '].includes(event.key)) {
            event.preventDefault();
            event.target.click();
            return;
        }

        if (event.key === 'Escape') {
            closeConversation();
        }
    });

    const restoreConversation = () => {
        try {
            const savedConversation = JSON.parse(localStorage.getItem(chatStateKey) || 'null');
            if (!savedConversation) {
                return;
            }

            if (
                savedConversation.userId !== currentUserId
                || typeof savedConversation.url !== 'string'
                || typeof savedConversation.sendUrl !== 'string'
                || typeof savedConversation.name !== 'string'
            ) {
                clearStoredConversation();
                return;
            }

            const url = new URL(savedConversation.url, window.location.origin);
            const sendUrl = new URL(savedConversation.sendUrl, window.location.origin);
            if (url.origin !== window.location.origin || sendUrl.origin !== window.location.origin) {
                clearStoredConversation();
                return;
            }

            setChatFullscreen(savedConversation.fullscreen === true, false);
            void openConversation(url.href, sendUrl.href, savedConversation.name, null, false);
        } catch (error) {
            clearStoredConversation();
            console.warn('Unable to restore the open conversation:', error);
        }
    };

    restoreConversation();
}

document.addEventListener('click', async (event) => {
    const button = event.target.closest('.content-translate-button');
    if (!button || button.disabled) {
        return;
    }

    if (!button.dataset.translationUrl) {
        return;
    }

    const block = button.closest('.content-translation-block');
    if (block && button.dataset.translationReplace !== undefined) {
        const source = block.querySelector('.content-translation-source');
        if (!source) {
            return;
        }

        if (button.dataset.translated === '1') {
            source.textContent = button.dataset.original;
            button.dataset.translated = '0';
            return;
        }

        const original = source.textContent;
        button.disabled = true;
        try {
            const response = await fetch(button.dataset.translationUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.message || button.dataset.translationError || 'Translation is unavailable right now.');
            }
            button.dataset.original = original;
            button.dataset.translated = '1';
            source.textContent = data.translation;
        } catch (error) {
            button.title = error.message || button.dataset.translationError || 'Translation is unavailable right now.';
        } finally {
            button.disabled = false;
        }
        return;
    }

    const container = block || button.closest('.content-translation-source')?.parentElement || button.parentElement;
    const result = container?.querySelector('.content-translation-result');
    if (!result) {
        return;
    }

    button.disabled = true;
    result.hidden = false;
    result.textContent = button.dataset.translationLoading || 'Searching...';

    try {
        const response = await fetch(button.dataset.translationUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const data = await response.json();
        if (!response.ok) {
            throw new Error(data.message || button.dataset.translationError || 'Translation is unavailable right now.');
        }
        result.textContent = data.translation;
    } catch (error) {
        result.textContent = error.message || button.dataset.translationError || 'Translation is unavailable right now.';
    } finally {
        button.disabled = false;
    }
});

document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('helpSidebar');
    const toggle = document.getElementById('helpSidebarToggle');
    const close = document.getElementById('helpSidebarClose');
    const backdrop = document.getElementById('helpSidebarBackdrop');

    if (!sidebar || !toggle || !close || !backdrop) {
        return;
    }

    const isMobile = () => window.innerWidth <= 991.98;

    const openSidebar = () => {
        if (!isMobile()) {
            return;
        }

        sidebar.classList.add('is-open');
        backdrop.classList.add('is-visible');
        document.body.classList.add('help-sidebar-open');

        toggle.setAttribute('aria-expanded', 'true');
        sidebar.setAttribute('aria-hidden', 'false');
    };

    const closeSidebar = () => {
        sidebar.classList.remove('is-open');
        backdrop.classList.remove('is-visible');
        document.body.classList.remove('help-sidebar-open');

        toggle.setAttribute('aria-expanded', 'false');

        if (isMobile()) {
            sidebar.setAttribute('aria-hidden', 'true');
        } else {
            sidebar.setAttribute('aria-hidden', 'false');
        }
    };

    toggle.addEventListener('click', openSidebar);
    close.addEventListener('click', closeSidebar);
    backdrop.addEventListener('click', closeSidebar);

    // メニューやカレンダーの日付を選択したら閉じる
    sidebar.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (isMobile()) {
                closeSidebar();
            }
        });
    });

    // Escキーで閉じる
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });

    // PC幅に戻したときは状態をリセット
    window.addEventListener('resize', () => {
        if (!isMobile()) {
            closeSidebar();
            sidebar.setAttribute('aria-hidden', 'false');
        }
    });
});

document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('eventSidebar');
    const toggle = document.getElementById('eventSidebarToggle');
    const close = document.getElementById('eventSidebarClose');
    const backdrop = document.getElementById('eventSidebarBackdrop');

    if (!sidebar || !toggle || !close || !backdrop) {
        return;
    }

    const isMobile = () => window.innerWidth <= 991.98;

    const openSidebar = () => {
        if (!isMobile()) {
            return;
        }

        sidebar.classList.add('is-open');
        backdrop.classList.add('is-visible');
        document.body.classList.add('event-sidebar-open');

        toggle.setAttribute('aria-expanded', 'true');
        sidebar.setAttribute('aria-hidden', 'false');
    };

    const closeSidebar = () => {
        sidebar.classList.remove('is-open');
        backdrop.classList.remove('is-visible');
        document.body.classList.remove('event-sidebar-open');

        toggle.setAttribute('aria-expanded', 'false');

        sidebar.setAttribute(
            'aria-hidden',
            isMobile() ? 'true' : 'false'
        );
    };

    toggle.addEventListener('click', openSidebar);
    close.addEventListener('click', closeSidebar);
    backdrop.addEventListener('click', closeSidebar);

    sidebar.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (isMobile()) {
                closeSidebar();
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });

    window.addEventListener('resize', () => {
        if (!isMobile()) {
            closeSidebar();
            sidebar.setAttribute('aria-hidden', 'false');
        }
    });
});
