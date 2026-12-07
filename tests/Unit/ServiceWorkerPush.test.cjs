const { readFileSync } = require('node:fs');
const path = require('node:path');
const { runInNewContext } = require('node:vm');
const { test } = require('node:test');
const assert = require('node:assert/strict');

test('a failed OS notification does not block the in-app incoming call message', async () => {
	const listeners = new Map();
	const postedMessages = [];
	let waitUntilPromise;
	const call = { id: 'call-789', media_type: 'audio', caller_id: 17, caller_name: 'Caller' };
	const self = {
		addEventListener(type, listener) {
			listeners.set(type, listener);
		},
		registration: {
			showNotification: async () => {
				throw new Error('Notification display is unavailable.');
			},
		},
		clients: {
			matchAll: async () => [{
				postMessage(message) {
					postedMessages.push(message);
				},
			}],
		},
	};
	const source = readFileSync(path.resolve('public/sw.js'), 'utf8');

	runInNewContext(source, {
		self,
		console: { error() {} },
		URL,
	});

	listeners.get('push')({
		data: {
			json: () => ({ kind: 'message_call', call, title: 'Incoming call' }),
		},
		waitUntil(promise) {
			waitUntilPromise = promise;
		},
	});

	await waitUntilPromise;
	assert.equal(postedMessages.length, 1);
	assert.equal(postedMessages[0].type, 'incoming-message-call');
	assert.equal(postedMessages[0].call.id, call.id);
	assert.equal(postedMessages[0].call.media_type, call.media_type);
});
