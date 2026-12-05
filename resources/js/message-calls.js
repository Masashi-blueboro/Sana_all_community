import { requestCallMedia, setMicrophoneEnabled } from './call-media-controls.mjs';

const chatPanel = document.getElementById('message-chat-panel');
const callOverlay = document.getElementById('message-call-overlay');

if (chatPanel && callOverlay) {
	const callTitle = callOverlay.querySelector('#message-call-title');
	const callStatus = callOverlay.querySelector('#message-call-status');
	const callPermissionStatus = chatPanel.querySelector('#message-call-permission-status');
	const microphoneButton = callOverlay.querySelector('[data-call-action="toggle-microphone"]');
	const microphoneIcon = callOverlay.querySelector('[data-call-microphone-icon]');
	const microphoneLabel = callOverlay.querySelector('[data-call-microphone-label]');
	const audioState = callOverlay.querySelector('#message-call-audio-state');
	const videoStage = callOverlay.querySelector('#message-call-stage');
	const localVideo = callOverlay.querySelector('#message-call-local-video');
	const remoteVideo = callOverlay.querySelector('#message-call-remote-video');
	const remoteAudio = callOverlay.querySelector('#message-call-remote-audio');
	const sidebarToggle = callOverlay.querySelector('[data-call-sidebar-toggle]');
	const chatViewTabs = chatPanel.querySelector('[data-message-chat-view-tabs]');
	const chatPanelParent = chatPanel.parentNode;
	const chatPanelNextSibling = chatPanel.nextSibling;
	const actions = Object.fromEntries(
		[...callOverlay.querySelectorAll('[data-call-action]')].map((button) => [button.dataset.callAction, button]),
	);
	const labels = {
		voiceCall: callOverlay.dataset.labelVoiceCall,
		videoCall: callOverlay.dataset.labelVideoCall,
		incomingCall: callOverlay.dataset.labelIncomingCall,
		calling: callOverlay.dataset.labelCalling,
		connecting: callOverlay.dataset.labelConnecting,
		connected: callOverlay.dataset.labelConnected,
		callEnded: callOverlay.dataset.labelCallEnded,
		callFailed: callOverlay.dataset.labelCallFailed,
		permissionError: callOverlay.dataset.labelPermissionError,
		muteMicrophone: callOverlay.dataset.labelMuteMicrophone,
		unmuteMicrophone: callOverlay.dataset.labelUnmuteMicrophone,
	};
	const iceServers = [
		{ urls: 'stun:stun.l.google.com:19302' },
		{ urls: 'stun:stun.cloudflare.com:3478' },
	];
	const incomingCallPollInterval = 20000;
	const sleep = (milliseconds) => new Promise((resolve) => window.setTimeout(resolve, milliseconds));
	const waitForPageVisible = () => new Promise((resolve) => {
		if (document.visibilityState !== 'hidden') {
			resolve();
			return;
		}

		const handleVisibilityChange = () => {
			if (document.visibilityState !== 'hidden') {
				document.removeEventListener('visibilitychange', handleVisibilityChange);
				resolve();
			}
		};

		document.addEventListener('visibilitychange', handleVisibilityChange);
	});
	let activeCall = null;
	let callStartPending = false;
	let incomingPollFailures = 0;
	let pendingNotificationCallId = null;
	let callSidebarOpen = false;
	let chatPanelWasHiddenBeforeCall = chatPanel.hidden;

	const callUrl = (template, marker, value) => template.replace(marker, encodeURIComponent(value));
	const restoreChatPanelPosition = () => {
		if (chatPanel.parentNode !== callOverlay && !callSidebarOpen) {
			return;
		}

		const nextSibling = chatPanelNextSibling?.parentNode === chatPanelParent ? chatPanelNextSibling : null;
		chatPanelParent.insertBefore(chatPanel, nextSibling);
	};
	const setCallSidebarOpen = (open) => {
		if (open === callSidebarOpen) {
			return;
		}

		if (open) {
			if (!activeCall) {
				return;
			}

			callOverlay.append(chatPanel);
			chatPanel.classList.add('message-chat-panel--call-docked');
			chatPanel.hidden = false;
			chatViewTabs.hidden = false;
			callOverlay.classList.add('message-call-overlay--sidebar-open');
			callSidebarOpen = true;
		} else {
			chatPanel.classList.remove('message-chat-panel--call-docked');
			chatViewTabs.hidden = true;
			callOverlay.classList.remove('message-call-overlay--sidebar-open');
			callSidebarOpen = false;
			restoreChatPanelPosition();
			chatPanel.hidden = activeCall ? true : chatPanelWasHiddenBeforeCall;
		}

		sidebarToggle?.setAttribute('aria-expanded', String(callSidebarOpen));
	};
	const restoreCallChatPanel = () => {
		if (callSidebarOpen) {
			setCallSidebarOpen(false);
		}
		chatPanel.hidden = chatPanelWasHiddenBeforeCall;
		chatPanelWasHiddenBeforeCall = true;
	};
	const openCallConversation = (state) => {
		if (!state.participantId) {
			return;
		}

		window.dispatchEvent(new CustomEvent('sana:open-message-conversation', {
			detail: {
				url: callUrl(callOverlay.dataset.messageConversationUrlTemplate, '__USER__', state.participantId),
				sendUrl: callUrl(callOverlay.dataset.messageSendUrlTemplate, '__USER__', state.participantId),
				name: state.participantName,
			},
		}));
	};

	const requestJson = async (url, method = 'GET', payload = null, { keepalive = false } = {}) => {
		const headers = {
			Accept: 'application/json',
			'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
			'X-Requested-With': 'XMLHttpRequest',
		};
		const options = { method, credentials: 'same-origin', headers };
		if (keepalive) {
			options.keepalive = true;
		}

		if (payload !== null) {
			headers['Content-Type'] = 'application/json';
			options.body = JSON.stringify(payload);
		}

		const response = await fetch(url, options);
		const contentType = response.headers.get('content-type') || '';
		const body = contentType.includes('application/json') ? await response.json() : null;

		if (!response.ok) {
			const error = new Error(body?.message || `Call request failed (${response.status}).`);
			error.status = response.status;
			throw error;
		}

		if (!body) {
			throw new Error('The server returned an invalid call response.');
		}

		return body;
	};

	const notifyCallLogUpdated = (state) => {
		if (!state.participantId) {
			return;
		}

		window.dispatchEvent(new CustomEvent('sana:message-call-log-updated', {
			detail: { participantId: state.participantId },
		}));
	};

	const recordFailedCallAttempt = async (state) => {
		try {
			await requestJson(
				callUrl(callOverlay.dataset.failureUrlTemplate, '__USER__', state.participantId),
				'POST',
				{ media_type: state.mediaType },
			);
			notifyCallLogUpdated(state);
		} catch (error) {
			console.error('Unable to record a failed call attempt:', error);
		}
	};

	const setVisibleActions = (names) => {
		Object.entries(actions).forEach(([name, button]) => {
			button.hidden = !names.includes(name);
			button.disabled = false;
		});
	};

	const setCallPermissionStatus = (message) => {
		callPermissionStatus.textContent = message;
		callPermissionStatus.hidden = message === '';
	};

	const setCallActions = (state, names) => {
		const hasAudioTrack = Boolean(state.localStream?.getAudioTracks().length);
		setVisibleActions(hasAudioTrack ? [...names, 'toggle-microphone'] : names);
	};

	const updateMicrophoneControl = (state) => {
		const label = state.microphoneMuted ? labels.unmuteMicrophone : labels.muteMicrophone;
		microphoneButton.setAttribute('aria-pressed', String(state.microphoneMuted));
		microphoneButton.setAttribute('aria-label', label);
		microphoneButton.title = label;
		microphoneLabel.textContent = label;
		microphoneIcon.classList.toggle('fa-microphone', !state.microphoneMuted);
		microphoneIcon.classList.toggle('fa-microphone-slash', state.microphoneMuted);
	};

	const setCallStatus = (state, message) => {
		if (activeCall === state && !state.finished) {
			callStatus.textContent = message;
		}
	};

	const stopMedia = (state) => {
		if (state.pc) {
			state.pc.onicecandidate = null;
			state.pc.ontrack = null;
			state.pc.onconnectionstatechange = null;
			state.pc.oniceconnectionstatechange = null;
			state.pc.close();
			state.pc = null;
		}

		if (state.localStream) {
			state.localStream.getTracks().forEach((track) => track.stop());
			state.localStream = null;
		}

		localVideo.srcObject = null;
		remoteVideo.srcObject = null;
		remoteAudio.srcObject = null;
	};

	const clearCall = (state) => {
		if (activeCall !== state) {
			return;
		}

		state.finished = true;
		if (state.dismissTimer) {
			window.clearTimeout(state.dismissTimer);
		}
		stopMedia(state);
		activeCall = null;
		restoreCallChatPanel();
		callOverlay.hidden = true;
		callTitle.textContent = '';
		callStatus.textContent = '';
		audioState.hidden = false;
		videoStage.hidden = true;
	};

	const finishLocally = (state, message = labels.callEnded) => {
		if (activeCall !== state || state.finished) {
			return;
		}

		state.finished = true;
		stopMedia(state);
		state.phase = 'ended';
		videoStage.hidden = true;
		audioState.hidden = false;
		setVisibleActions([]);
		callStatus.textContent = message;
		state.dismissTimer = window.setTimeout(() => clearCall(state), 1200);
	};

	const displayCall = (state, title, status) => {
		if (!activeCall) {
			chatPanelWasHiddenBeforeCall = chatPanel.hidden;
		}
		activeCall = state;
		callTitle.textContent = title;
		callStatus.textContent = status;
		callOverlay.hidden = false;
		audioState.hidden = state.mediaType === 'video' && state.phase !== 'incoming';
		videoStage.hidden = state.mediaType !== 'video' || state.phase === 'incoming';
	};

	const closeCallNotification = (state) => {
		if (!state.callId || !navigator.serviceWorker) {
			return;
		}

		void navigator.serviceWorker.ready.then(async (registration) => {
			if (typeof registration.getNotifications !== 'function') {
				return;
			}

			const notifications = await registration.getNotifications({
				tag: `message-call-${state.callId}`,
			});
			notifications.forEach((notification) => notification.close());
		}).catch((error) => {
			console.warn('Unable to close the incoming call notification:', error);
		});
	};

	const createCallState = (role, mediaType, participantId, participantName) => ({
		role,
		phase: role === 'caller' ? 'starting' : 'incoming',
		callId: null,
		mediaType,
		participantId,
		participantName,
		pc: null,
		localStream: null,
		microphoneMuted: false,
		remoteStream: null,
		remoteDescriptionSet: false,
		appliedAnswerSdp: null,
		offerSdp: null,
		lastSignalId: 0,
		pendingLocalCandidates: [],
		pendingRemoteCandidates: [],
		candidateSendQueue: Promise.resolve(),
		pollFailures: 0,
		finished: false,
		ending: false,
	});

	const showLocalStream = (state) => {
		updateMicrophoneControl(state);
		if (state.mediaType === 'video') {
			localVideo.srcObject = state.localStream;
			videoStage.hidden = false;
			audioState.hidden = true;
			localVideo.play().catch((error) => {
				console.warn('Unable to play the local call preview:', error);
			});
		} else {
			videoStage.hidden = true;
			audioState.hidden = false;
		}
	};

	const handleRemoteTrack = (state, event) => {
		const stream = event.streams?.[0];
		if (stream) {
			if (state.mediaType === 'video') {
				remoteVideo.srcObject = stream;
				remoteVideo.play().catch((error) => {
					console.warn('Unable to play remote call media:', error);
				});
			} else {
				remoteAudio.srcObject = stream;
				remoteAudio.play().catch((error) => {
					console.warn('Unable to play remote call audio:', error);
				});
			}
			return;
		}

		if (event.track) {
			if (!state.remoteStream && window.MediaStream) {
				state.remoteStream = new MediaStream();
			}
			if (!state.remoteStream) {
				setCallStatus(state, labels.callFailed);
				return;
			}

			state.remoteStream.addTrack(event.track);
			const target = state.mediaType === 'video' ? remoteVideo : remoteAudio;
			target.srcObject = state.remoteStream;
			target.play().catch((error) => {
				console.warn('Unable to play remote call media:', error);
			});
		}
	};

	const sendCandidate = (state, candidate) => {
		state.candidateSendQueue = state.candidateSendQueue
			.then(async () => {
				if (activeCall !== state || state.finished || state.ending || !state.callId) {
					return;
				}

				await requestJson(
					callUrl(callOverlay.dataset.candidatesUrlTemplate, '__CALL__', state.callId),
					'POST',
					{ candidate },
				);
			})
			.catch((error) => {
				if (activeCall !== state || state.finished || state.ending || [403, 404, 409, 410].includes(error.status)) {
					return;
				}

				console.error('Failed to send a WebRTC ICE candidate:', error);
				setCallStatus(state, error.message || labels.callFailed);
			});
	};

	const flushLocalCandidates = (state) => {
		state.pendingLocalCandidates.splice(0).forEach((candidate) => sendCandidate(state, candidate));
	};

	const addRemoteCandidate = async (state, candidate) => {
		if (!state.pc || !state.pc.remoteDescription) {
			state.pendingRemoteCandidates.push(candidate);
			return;
		}

		await state.pc.addIceCandidate(candidate);
	};

	const flushRemoteCandidates = async (state) => {
		const candidates = state.pendingRemoteCandidates.splice(0);
		for (const candidate of candidates) {
			await state.pc.addIceCandidate(candidate);
		}
	};

	const createPeerConnection = (state) => {
		if (!window.RTCPeerConnection) {
			throw new Error(labels.callFailed);
		}

		const connection = new RTCPeerConnection({ iceServers });
		state.pc = connection;
		state.localStream.getTracks().forEach((track) => connection.addTrack(track, state.localStream));
		connection.onicecandidate = (event) => {
			if (!event.candidate || activeCall !== state) {
				return;
			}

			const candidate = event.candidate.toJSON();
			if (state.callId) {
				sendCandidate(state, candidate);
			} else {
				state.pendingLocalCandidates.push(candidate);
			}
		};
		connection.ontrack = (event) => handleRemoteTrack(state, event);
		connection.onconnectionstatechange = () => {
			if (activeCall !== state || state.finished || state.ending) {
				return;
			}

			if (connection.connectionState === 'connected') {
				state.phase = 'accepted';
				setCallStatus(state, labels.connected);
				setVisibleActions(['hangup']);
			} else if (connection.connectionState === 'failed') {
				void endCall(state, 'failed');
			}
		};
		connection.oniceconnectionstatechange = () => {
			if (activeCall === state && !state.finished && !state.ending && connection.iceConnectionState === 'failed') {
				void endCall(state, 'failed');
			}
		};

		return connection;
	};

	const handlePollResponse = async (state, data) => {
		if (activeCall !== state || state.finished || !data.call) {
			return false;
		}

		const call = data.call;
		if (['missed', 'declined', 'cancelled', 'ended'].includes(call.status)) {
			const message = ['missed', 'declined', 'cancelled'].includes(call.status)
				? labels.callFailed
				: labels.callEnded;
			finishLocally(state, message);
			notifyCallLogUpdated(state);
			return false;
		}

		if (call.status === 'accepted' && state.role === 'callee' && state.phase === 'incoming') {
			finishLocally(state, labels.callEnded);
			return false;
		}

		if (state.role === 'callee' && call.offer_sdp) {
			state.offerSdp = call.offer_sdp;
		}

		if (state.role === 'caller' && call.status === 'accepted' && call.answer_sdp) {
			if (state.appliedAnswerSdp !== call.answer_sdp) {
				await state.pc.setRemoteDescription({ type: 'answer', sdp: call.answer_sdp });
				state.appliedAnswerSdp = call.answer_sdp;
				state.remoteDescriptionSet = true;
				await flushRemoteCandidates(state);
			}
			state.phase = 'accepted';
			setCallStatus(
				state,
				state.pc?.connectionState === 'connected' ? labels.connected : labels.connecting,
			);
			setVisibleActions(['hangup']);
		}

		for (const signal of data.signals || []) {
			const signalId = Number(signal.id);
			if (signalId <= state.lastSignalId) {
				continue;
			}

			state.lastSignalId = signalId;
			await addRemoteCandidate(state, signal.candidate);
		}

		return true;
	};

	const pollCall = async (state) => {
		while (activeCall === state && !state.finished && !state.ending) {
			try {
				const data = await requestJson(
					callUrl(callOverlay.dataset.pollUrlTemplate, '__CALL__', state.callId),
					'POST',
					{ after_signal_id: state.lastSignalId },
				);
				if (activeCall !== state || state.finished || state.ending) {
					return;
				}
				state.pollFailures = 0;
				const shouldContinue = await handlePollResponse(state, data);
				if (!shouldContinue) {
					return;
				}
			} catch (error) {
				if (activeCall !== state || state.finished || state.ending) {
					return;
				}

				if ([403, 404, 410].includes(error.status)) {
					finishLocally(state);
					notifyCallLogUpdated(state);
					return;
				}

				state.pollFailures += 1;
				if (state.pollFailures === 1) {
					console.error('Failed to poll the active call:', error);
				}
				setCallStatus(state, error.message || labels.callFailed);
				await sleep(Math.min(1000 * (2 ** Math.min(state.pollFailures, 3)), 8000));
				continue;
			}

			await sleep(1000);
		}
	};

	const getCallMedia = async (state) => {
		if (!navigator.mediaDevices?.getUserMedia) {
			throw new Error(labels.permissionError);
		}

		try {
			return await requestCallMedia(navigator.mediaDevices, state.mediaType);
		} catch (error) {
			if (error.name === 'NotAllowedError' || error.name === 'NotFoundError' || error.name === 'SecurityError') {
				throw new Error(labels.permissionError);
			}
			throw error;
		}
	};

	const startCall = async (mediaType) => {
		if (activeCall || callStartPending || chatPanel.hidden || !chatPanel.dataset.participantId) {
			return;
		}

		const state = createCallState(
			'caller',
			mediaType,
			chatPanel.dataset.participantId,
			chatPanel.dataset.participantName || '',
		);
		setCallPermissionStatus('');
		callStartPending = true;
		displayCall(
			state,
			mediaType === 'video' ? labels.videoCall : labels.voiceCall,
			`${labels.calling} ${state.participantName}`,
		);
		setVisibleActions(['cancel']);
		try {
			state.localStream = await getCallMedia(state);
		} catch (error) {
			if (activeCall === state && !state.finished) {
				console.warn('Call not started because local media access failed:', error);
				const message = error.message || labels.permissionError;
				setCallPermissionStatus(message);
				setCallStatus(state, message);
				setVisibleActions(['cancel']);
				void recordFailedCallAttempt(state);
			}
			return;
		} finally {
			callStartPending = false;
		}

		if (activeCall !== state || state.finished || state.ending || chatPanel.hidden) {
			state.localStream.getTracks().forEach((track) => track.stop());
			state.localStream = null;
			return;
		}

		try {
			showLocalStream(state);
			setCallActions(state, ['cancel']);
			const connection = createPeerConnection(state);
			const offer = await connection.createOffer();
			await connection.setLocalDescription(offer);
			if (activeCall !== state || state.finished || state.ending) {
				return;
			}
			const response = await requestJson(
				callUrl(callOverlay.dataset.startUrlTemplate, '__USER__', state.participantId),
				'POST',
				{ media_type: mediaType, offer_sdp: connection.localDescription.sdp },
			);
			state.callId = response.call.id;
			notifyCallLogUpdated(state);

			if (activeCall !== state || state.finished || state.ending) {
				await requestJson(
					callUrl(callOverlay.dataset.statusUrlTemplate, '__CALL__', state.callId),
					'PATCH',
					{ status: 'cancelled' },
				);
				notifyCallLogUpdated(state);
				return;
			}

			state.phase = 'outgoing';
			flushLocalCandidates(state);
			setCallStatus(state, `${labels.calling} ${state.participantName}`);
			setCallActions(state, ['cancel']);
			void pollCall(state);
		} catch (error) {
			if (activeCall !== state || state.finished) {
				console.error('Failed to finish a call that was cancelled while starting:', error);
				return;
			}

			console.error('Unable to start a peer-to-peer call:', error);
			stopMedia(state);
			closeCallNotification(state);
			state.phase = 'failed';
			setCallStatus(state, error.message || labels.callFailed);
			setVisibleActions(['cancel']);
			if (state.callId) {
				void requestJson(
					callUrl(callOverlay.dataset.statusUrlTemplate, '__CALL__', state.callId),
					'PATCH',
					{ status: 'failed' },
					{ keepalive: true },
				).then(() => notifyCallLogUpdated(state)).catch((statusError) => {
					console.error('Failed to record an unsuccessful call:', statusError);
				});
			} else {
				void recordFailedCallAttempt(state);
			}
		}
	};

	const answerCall = async (state) => {
		if (activeCall !== state || state.role !== 'callee' || state.phase !== 'incoming') {
			return;
		}

		state.phase = 'answering';
		setVisibleActions([]);
		setCallStatus(state, labels.connecting);
		closeCallNotification(state);

		try {
			state.localStream = await getCallMedia(state);
			if (activeCall !== state || state.finished || state.ending) {
				state.localStream.getTracks().forEach((track) => track.stop());
				return;
			}

			showLocalStream(state);
			setCallActions(state, []);
			const response = await requestJson(
				callUrl(callOverlay.dataset.pollUrlTemplate, '__CALL__', state.callId),
				'POST',
				{ after_signal_id: state.lastSignalId },
			);
			const shouldContinue = await handlePollResponse(state, response);
			if (!shouldContinue || activeCall !== state || state.finished || state.ending) {
				return;
			}
			if (!state.offerSdp) {
				throw new Error(labels.callFailed);
			}

			const connection = createPeerConnection(state);
			await connection.setRemoteDescription({ type: 'offer', sdp: state.offerSdp });
			state.remoteDescriptionSet = true;
			await flushRemoteCandidates(state);
			const answer = await connection.createAnswer();
			await connection.setLocalDescription(answer);
			await requestJson(
				callUrl(callOverlay.dataset.answerUrlTemplate, '__CALL__', state.callId),
				'POST',
				{ answer_sdp: connection.localDescription.sdp },
			);

			if (activeCall !== state || state.finished || state.ending) {
				return;
			}

			state.phase = 'accepted';
			setCallStatus(state, labels.connecting);
			setCallActions(state, ['hangup']);
			flushLocalCandidates(state);
		} catch (error) {
			if (activeCall !== state || state.finished) {
				return;
			}

			if (error.status === 404 || error.status === 410) {
				finishLocally(state);
				notifyCallLogUpdated(state);
				return;
			}

			console.error('Unable to answer the peer-to-peer call:', error);
			if (state.localStream || state.pc) {
				stopMedia(state);
			}
			state.phase = 'incoming';
			setCallStatus(state, error.message || labels.callFailed);
			setVisibleActions(['answer', 'decline']);
		}
	};

	const endCall = (state, status) => {
		if (activeCall !== state || state.ending) {
			return;
		}

		state.ending = true;
		const callId = state.callId;
		closeCallNotification(state);
		finishLocally(
			state,
			['declined', 'cancelled', 'failed'].includes(status) ? labels.callFailed : labels.callEnded,
		);

		if (!callId) {
			return;
		}

		void requestJson(
			callUrl(callOverlay.dataset.statusUrlTemplate, '__CALL__', callId),
			'PATCH',
			{ status },
			{ keepalive: true },
		).then(() => notifyCallLogUpdated(state)).catch((error) => {
			if (![403, 404, 409, 410].includes(error.status)) {
				console.error('Failed to notify the other participant that the call ended:', error);
			}
		});
	};

	const showIncomingCall = (call, startPolling = true) => {
		if (activeCall) {
			return null;
		}

		const state = createCallState('callee', call.media_type, call.caller_id || '', call.caller_name || '');
		state.callId = call.id;
		notifyCallLogUpdated(state);
		displayCall(
			state,
			call.media_type === 'video' ? labels.videoCall : labels.voiceCall,
			`${labels.incomingCall} ${state.participantName}`,
		);
		setVisibleActions(['answer', 'decline']);
		actions.answer.focus({ preventScroll: true });
		if (startPolling) {
			void pollCall(state);
		}

		return state;
	};

	const pollIncomingCalls = async () => {
		while (true) {
			if (document.visibilityState === 'hidden') {
				await waitForPageVisible();
				continue;
			}

			if (!activeCall && !pendingNotificationCallId) {
				try {
					const response = await requestJson(callOverlay.dataset.incomingUrl);
					incomingPollFailures = 0;
					if (response.call && !activeCall) {
						showIncomingCall(response.call);
					}
				} catch (error) {
					incomingPollFailures += 1;
					if (incomingPollFailures === 1) {
						console.error('Failed to check for incoming calls:', error);
					}
				}
			}

			await sleep(incomingCallPollInterval);
		}
	};

	const showIncomingCallFromPush = (call) => {
		if (!call?.id || !['audio', 'video'].includes(call.media_type) || activeCall) {
			return;
		}

		showIncomingCall(call);
	};

	const openIncomingCallFromNotification = async (callId, action) => {
		try {
			const response = await requestJson(callOverlay.dataset.incomingUrl);
			const call = response.call;
			if (!call || String(call.id) !== String(callId)) {
				return;
			}

			let state = activeCall;
			if (state && String(state.callId) !== String(callId)) {
				return;
			}
			if (!state) {
				state = showIncomingCall(call);
			}
			if (!state) {
				return;
			}

			if (action === 'answer') {
				void answerCall(state);
			} else if (action === 'decline') {
				void endCall(state, 'declined');
			}
		} catch (error) {
			if (![403, 404, 410].includes(error.status)) {
				console.error('Failed to open an incoming call notification:', error);
			}
		} finally {
			if (pendingNotificationCallId === callId) {
				pendingNotificationCallId = null;
			}
		}
	};

	const consumeNotificationCall = () => {
		const url = new URL(window.location.href);
		const callId = url.searchParams.get('messageCallId');
		const action = url.searchParams.get('messageCallAction');

		if (callId || action) {
			url.searchParams.delete('messageCallId');
			url.searchParams.delete('messageCallAction');
			window.history.replaceState(
				window.history.state,
				'',
				`${url.pathname}${url.search}${url.hash}`,
			);
		}

		return { callId, action };
	};

	chatPanel.querySelectorAll('[data-message-call-start]').forEach((button) => {
		button.addEventListener('click', () => {
			void startCall(button.dataset.messageCallStart);
		});
	});
	sidebarToggle?.addEventListener('click', () => {
		if (!activeCall) {
			return;
		}

		const shouldOpen = !callSidebarOpen;
		if (shouldOpen) {
			openCallConversation(activeCall);
		}
		setCallSidebarOpen(shouldOpen);
	});
	window.addEventListener('sana:message-conversation-closed', () => {
		if (activeCall && callSidebarOpen) {
			chatPanelWasHiddenBeforeCall = true;
			setCallSidebarOpen(false);
		}
	});

	callOverlay.addEventListener('click', (event) => {
		const button = event.target.closest('[data-call-action]');
		if (!button || !activeCall) {
			return;
		}

		const state = activeCall;
		switch (button.dataset.callAction) {
			case 'answer':
				void answerCall(state);
				break;
			case 'decline':
				void endCall(state, 'declined');
				break;
			case 'cancel':
				if (state.callId) {
					void endCall(state, 'cancelled');
				} else {
					clearCall(state);
				}
				break;
			case 'hangup':
				void endCall(state, 'ended');
				break;
			case 'toggle-microphone': {
				const muted = !state.microphoneMuted;
				if (!setMicrophoneEnabled(state.localStream, !muted)) {
					console.error('Unable to toggle the microphone because no audio track is available.');
					break;
				}
				state.microphoneMuted = muted;
				updateMicrophoneControl(state);
				break;
			}
			default:
				break;
		}
	});

	if (navigator.serviceWorker) {
		navigator.serviceWorker.addEventListener('message', (event) => {
			if (event.data?.type === 'incoming-message-call') {
				showIncomingCallFromPush(event.data.call);
			}
		});
	}

	const notificationCall = consumeNotificationCall();
	if (notificationCall.callId) {
		pendingNotificationCallId = notificationCall.callId;
		void openIncomingCallFromNotification(notificationCall.callId, notificationCall.action);
	}

	void pollIncomingCalls();
}
