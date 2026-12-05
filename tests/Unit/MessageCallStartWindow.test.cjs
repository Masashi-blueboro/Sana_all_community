const { test } = require('node:test');
const assert = require('node:assert/strict');

test('a video call window opens while camera permission is pending', async () => {
	const globals = ['document', 'window', 'navigator', 'fetch', 'CustomEvent'];
	const previous = new Map(globals.map(name => [name, Object.getOwnPropertyDescriptor(globalThis, name)]));
	const restoreGlobals = () => {
		globals.forEach((name) => {
			const descriptor = previous.get(name);
			if (descriptor) {
				Object.defineProperty(globalThis, name, descriptor);
			} else {
				delete globalThis[name];
			}
		});
	};
	const createElement = (properties = {}) => ({
		hidden: false,
		textContent: '',
		dataset: {},
		classList: { add() {}, remove() {}, toggle() {} },
		addEventListener() {},
		setAttribute() {},
		focus() {},
		...properties,
	});

	try {
		let rejectMedia;
		let startCallHandler;
		const actions = ['answer', 'decline', 'cancel', 'hangup', 'toggle-microphone']
			.map(action => createElement({ hidden: true, dataset: { callAction: action } }));
		const actionByName = Object.fromEntries(actions.map(button => [button.dataset.callAction, button]));
		const title = createElement();
		const status = createElement();
		const callElements = new Map([
			['#message-call-title', title],
			['#message-call-status', status],
			['#message-call-audio-state', createElement()],
			['#message-call-stage', createElement()],
			['#message-call-local-video', createElement()],
			['#message-call-remote-video', createElement()],
			['#message-call-remote-audio', createElement()],
			['[data-call-action="toggle-microphone"]', actionByName['toggle-microphone']],
			['[data-call-microphone-icon]', createElement()],
			['[data-call-microphone-label]', createElement()],
			['[data-call-sidebar-toggle]', createElement()],
		]);
		const permissionStatus = createElement();
		const startButton = createElement({
			dataset: { messageCallStart: 'video' },
			addEventListener(type, handler) {
				if (type === 'click') {
					startCallHandler = handler;
				}
			},
		});
		const chatPanel = createElement({
			hidden: false,
			dataset: { participantId: '42', participantName: 'Caller' },
			parentNode: { insertBefore() {} },
			querySelector: selector => selector === '#message-call-permission-status' ? permissionStatus : createElement(),
			querySelectorAll: selector => selector === '[data-message-call-start]' ? [startButton] : [],
		});
		const callOverlay = createElement({
			hidden: true,
			dataset: {
				failureUrlTemplate: 'https://community.test/calls/__USER__/failure',
				labelVoiceCall: 'Voice call',
				labelVideoCall: 'Video call',
				labelIncomingCall: 'Incoming call',
				labelCalling: 'Calling...',
				labelConnecting: 'Connecting...',
				labelConnected: 'Connected',
				labelCallEnded: 'Call ended',
				labelCallFailed: 'Unable to connect the call.',
				labelPermissionError: 'Allow microphone or camera access to make a call.',
				labelMuteMicrophone: 'Mute microphone',
				labelUnmuteMicrophone: 'Unmute microphone',
			},
			querySelector: selector => callElements.get(selector) || null,
			querySelectorAll: () => actions,
		});
		const document = {
			visibilityState: 'hidden',
			getElementById: id => id === 'message-chat-panel' ? chatPanel : callOverlay,
			querySelector: () => null,
			addEventListener() {},
		};
		const window = {
			location: { href: 'https://community.test/messages' },
			history: { state: null, replaceState() {} },
			addEventListener() {},
			dispatchEvent() {},
			setTimeout() {
				return 1;
			},
			clearTimeout() {},
		};
		const navigator = {
			mediaDevices: {
				getUserMedia: () => new Promise((resolve, reject) => {
					rejectMedia = reject;
				}),
			},
			serviceWorker: { addEventListener() {} },
		};
		globalThis.CustomEvent = class {
			constructor(type, options = {}) {
				this.type = type;
				this.detail = options.detail;
			}
		};
		globalThis.document = document;
		globalThis.window = window;
		Object.defineProperty(globalThis, 'navigator', { configurable: true, value: navigator });
		globalThis.fetch = () => Promise.resolve({
			ok: true,
			headers: { get: () => 'application/json' },
			json: async () => ({ logged: true }),
		});

		await import(`../../resources/js/message-calls.js?video-start-window-test=${Date.now()}`);
		assert.equal(typeof startCallHandler, 'function');

		startCallHandler();
		assert.equal(callOverlay.hidden, false);
		assert.equal(title.textContent, 'Video call');
		assert.equal(status.textContent, 'Calling... Caller');
		assert.equal(actionByName.cancel.hidden, false);

		const permissionError = new Error('Permission denied');
		permissionError.name = 'NotAllowedError';
		rejectMedia(permissionError);
		await new Promise(resolve => setImmediate(resolve));

		assert.equal(callOverlay.hidden, false);
		assert.equal(status.textContent, 'Allow microphone or camera access to make a call.');
	} finally {
		restoreGlobals();
	}
});
