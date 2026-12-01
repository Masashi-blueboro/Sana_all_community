const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

class Element {
    constructor() {
        this.listeners = new Map();
        this.children = {};
        this.value = '';
        this.src = '';
        this.disabled = false;
        this.hidden = false;
        this.classList = { toggle() {} };
    }

    addEventListener(type, handler) {
        const handlers = this.listeners.get(type) || [];
        handlers.push(handler);
        this.listeners.set(type, handlers);
    }

    emit(type, properties = {}) {
        return Promise.all((this.listeners.get(type) || []).map(handler => handler({ type, ...properties })));
    }

    querySelector(selector) { return this.children[selector]; }
    querySelectorAll(selector) { return [this.children[selector]].flat().filter(Boolean); }
}

function editor(response = { ok: true, json: async () => ({ url: "/saved.png", source: "/original.png" }) }) {
    const requests = [];
    const elements = { _token: { value: "csrf" }, name: { value: "Unsaved name" } };
    const form = new Element();
    form.elements = elements;
    const submitButton = new Element();
    const headerAvatar = new Element();
    const headerInitial = new Element();
    headerAvatar.hidden = true;
    const pending = new Map();
    const revoked = [];
    const animations = new Map();
    const previews = { avatar: [new Element(), new Element()], cover_image: [new Element(), new Element()] };
    let serial = 0;
    const controls = ['avatar', 'cover_image'].map(field => {
        const control = new Element();
        control.dataset = {
            imageControls: field, source: `/${field}-original.png`, canAdjust: '1',
            fallback: `/${field}-default.png`, savedPreview: `/${field}-saved.png`,
            uploadLost: '0', renderCrop: '0',
        };
        for (const selector of ['[data-image-save]', '[data-image-adjust]', '[data-image-remove]', '[data-image-undo]', '.profile-image-status']) {
            control.children[selector] = new Element();
        }
        control.children["[data-image-save]"].dataset = { url: `/images/${field}` };
        elements[field] = new Element();
        elements[field].files = [];
        elements[`remove_${field}`] = { value: '0' };
        elements[`${field}_upload_pending`] = { value: '0' };
        for (const [key, value] of Object.entries({ x: 50, y: 50, zoom: 1 })) {
            elements[`${field}_crop[${key}]`] = { value: String(value) };
        }
        previews[field].forEach(image => { image.src = control.dataset.savedPreview; });
        return control;
    });
    form.querySelectorAll = () => [submitButton, elements.avatar, elements.cover_image,
        ...controls.flatMap(control => Object.values(control.children))];
    const canvas = new Element();
    canvas.getContext = () => ({
        clearRect() {},
        drawImage(image, x, y, w, h) { canvas.drawing = `${image.src}:${x},${y},${w},${h}`; },
    });
    canvas.toDataURL = () => `data:image/png;${canvas.drawing}`;
    canvas.getBoundingClientRect = () => ({ width: 200, height: 200 });
    canvas.setPointerCapture = () => {};
    const dialog = new Element();
    dialog.dataset = { adjustPhoto: "写真を調整", adjustCover: "カバーを調整", saveFeedback: "保存すると反映されます", removeFeedback: "画像の保存で削除を確定" };
    dialog.open = false;
    dialog.showModal = () => { dialog.open = true; };
    dialog.close = () => {
        if (!dialog.open) return;
        dialog.open = false;
        queueMicrotask(() => dialog.emit('close'));
    };
    for (const selector of ['[data-crop-frame]', '.profile-crop-feedback', '[data-crop-reset]', '[data-crop-apply]']) {
        dialog.children[selector] = new Element();
    }
    dialog.children.canvas = canvas;
    dialog.children['[data-crop-cancel]'] = [new Element(), new Element()];
    const sliders = { x: new Element(), y: new Element(), zoom: new Element() };
    const feedback = new Element();
    const document = {
        getElementById(id) {
            if (id === 'profile-edit-form') return form;
            if (id === 'profile-image-dialog') return dialog;
            if (id === 'profile-image-title') return new Element();
            return sliders[id.replace('profile-crop-', '')];
        },
        querySelector: () => feedback,
        querySelectorAll(selector) {
            if (selector === '[data-image-controls]') return controls;
            if (selector === '[data-profile-saved-avatar]') return [headerAvatar];
            if (selector === '[data-profile-avatar-initial]') return [headerInitial];
            return previews[selector === '[data-avatar-preview]' ? 'avatar' : 'cover_image'];
        },
    };
    const context = {
        document, window: new Element(),
        FormData: class { constructor() { this.values = {}; } append(key, value) { this.values[key] = value; } },
        fetch: async (url, options) => { requests.push({ url, options }); return await response; },
        Image: class {
            naturalWidth = 400;
            naturalHeight = 200;
            set src(url) {
                this.url = url;
                const requests = pending.get(url) || [];
                requests.push(this);
                pending.set(url, requests);
            }
            get src() { return this.url; }
        },
        DataTransfer: class {
            constructor() { this.files = []; this.items = { add: file => this.files.push(file) }; }
        },
        URL: {
            createObjectURL: file => `blob:${file.name}-${++serial}`,
            revokeObjectURL: url => revoked.push(url),
        },
        requestAnimationFrame(callback) { const id = ++serial; animations.set(id, callback); return id; },
        cancelAnimationFrame(id) { animations.delete(id); },
    };
    vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../../public/js/profile-image-editor.js'), 'utf8'), context);
    return {
        dialog, canvas, elements, previews, sliders, revoked, pending, requests, feedback, form, submitButton, headerAvatar, headerInitial,
        control(field = 'avatar') { return controls.find(control => control.dataset.imageControls === field); },
        button(selector) { return dialog.children[selector]; },
        load(url) { const requests = pending.get(url) || []; assert.ok(requests.length); requests.forEach(image => image.onload()); pending.delete(url); },
        animate() { const callbacks = [...animations.values()]; animations.clear(); callbacks.forEach(callback => callback()); },
    };
}

function file(name) { return { name, type: 'image/png', size: 100 }; }

async function upload(ui, selected, apply = true) {
    ui.elements.avatar.files = [selected];
    const loading = ui.elements.avatar.emit('change');
    const source = [...ui.pending.keys()].find(url => url.startsWith('blob:'));
    ui.load(source);
    await loading;
    if (apply) await ui.button('[data-crop-apply]').emit('click');
    return source;
}

test('undoing removal retains the new upload marker and selected file', async () => {
    const ui = editor();
    const selected = file('new-photo.png');
    await upload(ui, selected);
    const preview = ui.previews.avatar[0].src;
    await ui.control().querySelector('[data-image-remove]').emit('click');
    assert.equal(ui.elements.avatar.files.length, 0);
    assert.equal(ui.elements.avatar_upload_pending.value, '0');
    await ui.control().querySelector('[data-image-undo]').emit('click');
    assert.equal(ui.elements.avatar.files[0], selected);
    assert.equal(ui.previews.avatar[0].src, preview);
    assert.equal(ui.elements.avatar_upload_pending.value, '1');
});

test('an old image finishing loading cannot replace a newly applied upload', async () => {
    const ui = editor();
    const oldLoad = ui.control().querySelector('[data-image-adjust]').emit('click');
    const selected = file('replacement.png');
    await upload(ui, selected);
    const preview = ui.previews.avatar[0].src;
    ui.load('/avatar-original.png');
    await oldLoad;
    assert.equal(ui.dialog.open, false);
    assert.equal(ui.previews.avatar[0].src, preview);
    assert.equal(ui.elements.avatar.files[0], selected);
});

test('removing a photo while it loads prevents an obsolete adjustment dialog from opening', async () => {
    const ui = editor();
    const oldLoad = ui.control().querySelector('[data-image-adjust]').emit('click');
    await ui.control().querySelector('[data-image-remove]').emit('click');
    ui.load('/avatar-original.png');
    await oldLoad;
    assert.equal(ui.dialog.open, false);
    assert.equal(ui.elements.remove_avatar.value, '1');
    assert.equal(ui.previews.avatar[0].src, '/avatar-default.png');
});

test('cancelling a replacement restores the previous upload and crop', async () => {
    const ui = editor();
    const previous = file('previous.png');
    const previousSource = await upload(ui, previous);
    const preview = ui.previews.avatar[0].src;
    const rejectedSource = await upload(ui, file('discarded.png'), false);
    ui.sliders.zoom.value = '2';
    await ui.sliders.zoom.emit('input');
    ui.animate();
    await ui.dialog.children['[data-crop-cancel]'][0].emit('click');
    await Promise.resolve();
    assert.equal(ui.previews.avatar[0].src, preview);
    assert.equal(ui.elements.avatar.files[0], previous);
    assert.equal(ui.elements['avatar_crop[zoom]'].value, 1);
    assert.ok(ui.revoked.includes(rejectedSource));
    assert.ok(!ui.revoked.includes(previousSource));
});

test('dragging changes the live preview while reset and cancel leave the saved fields unchanged', async () => {
    const ui = editor();
    const loading = ui.control().querySelector('[data-image-adjust]').emit('click');
    ui.load('/avatar-original.png');
    await loading;
    ui.sliders.zoom.value = '2';
    await ui.sliders.zoom.emit('input');
    ui.animate();
    const beforeDrag = ui.previews.avatar[0].src;
    await ui.canvas.emit('pointerdown', { pointerId: 1, pointerType: 'mouse', button: 0, clientX: 100, clientY: 100 });
    await ui.canvas.emit('pointermove', { pointerId: 1, clientX: 150, clientY: 100 });
    ui.animate();
    assert.notEqual(ui.previews.avatar[0].src, beforeDrag);
    assert.equal(ui.elements['avatar_crop[x]'].value, '50');
    await ui.button('[data-crop-reset]').emit('click');
    assert.equal(ui.sliders.zoom.value, 1);
    assert.equal(ui.sliders.x.value, 50);
    await ui.dialog.children['[data-crop-cancel]'][0].emit('click');
    await Promise.resolve();
    assert.equal(ui.previews.avatar[0].src, '/avatar-saved.png');
});

test('saving a photo sends only that image and keeps unsaved text fields', async () => {
    const ui = editor();
    const selected = file('new.png');
    await upload(ui, selected);
    await ui.control().querySelector('[data-image-save]').emit('click');
    const data = ui.requests[0].options.body.values;
    assert.equal(data.avatar, selected);
    assert.equal(data.name, undefined);
    assert.equal(data.cover_image, undefined);
    assert.equal(ui.elements.name.value, 'Unsaved name');
    assert.equal(ui.previews.avatar[0].src, '/saved.png');
    assert.equal(ui.elements.avatar.files.length, 0);
    assert.equal(ui.elements.avatar_upload_pending.value, '0');
    assert.equal(ui.feedback.textContent, 'Image saved.');
});

test('failed image save retains the selection for retry and displays validation errors', async () => {
    const ui = editor({ ok: false, json: async () => ({ errors: { avatar: ['Invalid image'] } }) });
    const selected = file('new.png');
    await upload(ui, selected);
    await ui.control().querySelector('[data-image-save]').emit('click');
    assert.equal(ui.elements.avatar.files[0], selected);
    assert.equal(ui.elements.avatar_upload_pending.value, '1');
    assert.equal(ui.feedback.textContent, 'Invalid image');
    assert.equal(ui.elements.avatar.disabled, false);
});

test('saved avatar updates the header, including first upload and removal', async () => {
    const response = { ok: true, json: async () => ({ url: '/saved.png', source: '/original.png' }) };
    const ui = editor(response);
    await upload(ui, file('new.png'));
    assert.equal(ui.headerAvatar.hidden, true);
    await ui.control().querySelector('[data-image-save]').emit('click');
    assert.equal(ui.headerAvatar.src, '/saved.png');
    assert.equal(ui.headerAvatar.hidden, false);
    assert.equal(ui.headerInitial.hidden, true);
    response.json = async () => ({ url: null, source: null });
    await ui.control().querySelector('[data-image-remove]').emit('click');
    await ui.control().querySelector('[data-image-save]').emit('click');
    assert.equal(ui.headerAvatar.src, '/avatar-default.png');
    assert.equal(ui.headerAvatar.hidden, true);
    assert.equal(ui.headerInitial.hidden, false);
});

test('image save blocks overlapping image and form saves and unlocks after failure', async () => {
    let finish;
    const ui = editor(new Promise(resolve => { finish = resolve; }));
    const pending = ui.control().querySelector('[data-image-save]').emit('click');
    assert.equal(ui.submitButton.disabled, true);
    let prevented = false;
    await ui.form.emit('submit', { preventDefault() { prevented = true; } });
    assert.equal(prevented, true);
    await ui.control('cover_image').querySelector('[data-image-save]').emit('click');
    assert.equal(ui.requests.length, 1);
    finish({ ok: false, json: async () => ({}) });
    await pending;
    assert.equal(ui.submitButton.disabled, false);
    assert.equal(ui.elements.avatar.disabled, false);
    prevented = false;
    await ui.form.emit('submit', { preventDefault() { prevented = true; } });
    assert.equal(prevented, false);
    await ui.control().querySelector('[data-image-save]').emit('click');
    assert.equal(ui.requests.length, 1);
    await ui.form.emit('submit', { preventDefault() { prevented = true; } });
    assert.equal(prevented, true);
});

test('image adjustment and removal use localized dialog messages', async () => {
    const ui = editor();
    await upload(ui, file('new.png'));
    assert.equal(ui.dialog.querySelector('.profile-crop-feedback').textContent, ui.dialog.dataset.saveFeedback);
    await ui.control().querySelector('[data-image-remove]').emit('click');
    assert.equal(ui.control().querySelector('.profile-image-status').textContent, ui.dialog.dataset.removeFeedback);
});
