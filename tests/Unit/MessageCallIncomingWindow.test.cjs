const { test } = require('node:test');
const assert = require('node:assert/strict');

test('an incoming call push opens the answer window in a background tab immediately', async () => {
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

		test('incoming call polling remains active when the page has a push subscription', async () => {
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
				const actions = ['answer', 'decline', 'cancel', 'hangup', 'toggle-microphone']
					.map(action => createElement({ dataset: { callAction: action } }));
				const actionByName = Object.fromEntries(actions.map(button => [button.dataset.callAction, button]));
				const callElements = new Map([
					['#message-call-title', createElement()],
					['#message-call-status', createElement()],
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
				const chatPanel = createElement({
					hidden: true,
					parentNode: { insertBefore() {} },
					querySelector: () => createElement(),
					querySelectorAll: () => [],
				});
				const callOverlay = createElement({
					hidden: true,
					dataset: {
						incomingUrl: 'https://community.test/calls/incoming',
						pollUrlTemplate: 'https://community.test/calls/__CALL__/poll',
						pushSubscribed: 'true',
						labelVoiceCall: 'Voice call',
						labelVideoCall: 'Video call',
						labelIncomingCall: 'Incoming call',
						labelCalling: 'Calling...',
						labelConnecting: 'Connecting...',
						labelConnected: 'Connected',
						labelCallEnded: 'Call ended',
						labelCallFailed: 'Call failed',
						labelPermissionError: 'Permission denied',
						labelNetworkNote: 'Network issue',
						labelMuteMicrophone: 'Mute microphone',
						labelUnmuteMicrophone: 'Unmute microphone',
					},
					querySelector: selector => callElements.get(selector) || null,
					querySelectorAll: () => actions,
				});
				const document = {
					visibilityState: 'visible',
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
				const navigator = { serviceWorker: { addEventListener() {} } };
				const incomingRequests = [];
				globalThis.CustomEvent = class {
					constructor(type, options = {}) {
						this.type = type;
						this.detail = options.detail;
					}
				};
				globalThis.document = document;
				globalThis.window = window;
				Object.defineProperty(globalThis, 'navigator', { configurable: true, value: navigator });
				globalThis.fetch = (url) => {
					if (url === callOverlay.dataset.incomingUrl) {
						incomingRequests.push(url);
						return Promise.resolve({
							ok: true,
							headers: { get: () => 'application/json' },
							json: async () => ({
								call: { id: 'call-456', media_type: 'audio', caller_id: 42, caller_name: 'Caller' },
							}),
						});
					}

					return new Promise(() => {});
				};

				await import(`../../resources/js/message-calls.js?polling-fallback-test=${Date.now()}`);
				await new Promise(resolve => setImmediate(resolve));

				assert.equal(incomingRequests.length, 1);
				assert.equal(callOverlay.hidden, false);
				assert.equal(callElements.get('#message-call-title').textContent, 'Voice call');
			} finally {
				restoreGlobals();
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
		focus() {
			this.focused = true;
		},
		...properties,
	});

	try {
		let pushMessageHandler;
		const actions = ['answer', 'decline', 'cancel', 'hangup', 'toggle-microphone']
			.map(action => createElement({ dataset: { callAction: action } }));
		const actionByName = Object.fromEntries(actions.map(button => [button.dataset.callAction, button]));
		const title = createElement();
		const status = createElement();
		const audioState = createElement();
		const videoStage = createElement();
		const microphoneIcon = createElement();
		const microphoneLabel = createElement();
		const sidebarToggle = createElement();
		const callElements = new Map([
			['#message-call-title', title],
			['#message-call-status', status],
			['#message-call-audio-state', audioState],
			['#message-call-stage', videoStage],
			['#message-call-local-video', createElement()],
			['#message-call-remote-video', createElement()],
			['#message-call-remote-audio', createElement()],
			['[data-call-action="toggle-microphone"]', actionByName['toggle-microphone']],
			['[data-call-microphone-icon]', microphoneIcon],
			['[data-call-microphone-label]', microphoneLabel],
			['[data-call-sidebar-toggle]', sidebarToggle],
		]);
		const chatPanel = createElement({
			hidden: false,
			dataset: {},
			parentNode: { insertBefore() {} },
			querySelector: selector => selector === '[data-message-chat-view-tabs]' ? createElement() : createElement(),
			querySelectorAll: () => [],
		});
		const callOverlay = createElement({
			hidden: true,
			dataset: {
				incomingUrl: 'https://community.test/calls/incoming',
				pollUrlTemplate: 'https://community.test/calls/__CALL__/poll',
				pushSubscribed: 'false',
				labelVoiceCall: 'Voice call',
				labelVideoCall: 'Video call',
				labelIncomingCall: 'Incoming call',
				labelCalling: 'Calling...',
				labelConnecting: 'Connecting...',
				labelConnected: 'Connected',
				labelCallEnded: 'Call ended',
				labelCallFailed: 'Call failed',
				labelPermissionError: 'Permission denied',
				labelNetworkNote: 'Network issue',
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
		globalThis.CustomEvent = class {
			constructor(type, options = {}) {
				this.type = type;
				this.detail = options.detail;
			}
		};
		const navigator = {
			serviceWorker: {
				addEventListener(type, handler) {
					if (type === 'message') {
						pushMessageHandler = handler;
					}
				},
			},
		};
		globalThis.document = document;
		globalThis.window = window;
		Object.defineProperty(globalThis, 'navigator', { configurable: true, value: navigator });
		globalThis.fetch = () => new Promise(() => {});

		await import(`../../resources/js/message-calls.js?incoming-window-test=${Date.now()}`);
		assert.equal(typeof pushMessageHandler, 'function');

		pushMessageHandler({
			data: {
				type: 'incoming-message-call',
				call: { id: 'call-123', media_type: 'video', caller_id: 42, caller_name: 'Caller' },
			},
		});

		assert.equal(callOverlay.hidden, false);
		assert.equal(title.textContent, 'Video call');
		assert.equal(status.textContent, 'Incoming call Caller');
		assert.equal(actionByName.answer.hidden, false);
		assert.equal(actionByName.decline.hidden, false);
		assert.equal(actionByName.answer.focused, true);
	} finally {
		restoreGlobals();
	}
});
