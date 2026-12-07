const { test } = require('node:test');
const assert = require('node:assert/strict');

test('setMicrophoneEnabled toggles every audio track without changing video tracks', async () => {
	const { setMicrophoneEnabled } = await import('../../resources/js/call-media-controls.mjs');
	const audioTracks = [{ enabled: true }, { enabled: true }];
	const videoTrack = { enabled: true };
	const stream = {
		getAudioTracks: () => audioTracks,
		getVideoTracks: () => [videoTrack],
	};

	assert.equal(setMicrophoneEnabled(stream, false), true);
	assert.deepEqual(audioTracks.map(track => track.enabled), [false, false]);
	assert.equal(videoTrack.enabled, true);

	assert.equal(setMicrophoneEnabled(stream, true), true);
	assert.deepEqual(audioTracks.map(track => track.enabled), [true, true]);
});

test('setMicrophoneEnabled reports when a stream has no audio tracks', async () => {
	const { setMicrophoneEnabled } = await import('../../resources/js/call-media-controls.mjs');

	assert.equal(setMicrophoneEnabled(undefined, false), false);
	assert.equal(setMicrophoneEnabled({ getAudioTracks: () => [] }, false), false);
});

test('requestCallMedia asks for a microphone on every call and a camera only for video', async () => {
	const { requestCallMedia } = await import('../../resources/js/call-media-controls.mjs');
	const requests = [];
	const mediaDevices = {
		getUserMedia: (constraints) => {
			requests.push(constraints);
			return Promise.resolve({});
		},
	};

	await requestCallMedia(mediaDevices, 'audio');
	await requestCallMedia(mediaDevices, 'video');

	assert.equal(requests.length, 2);
	assert.deepEqual(requests[0], {
		audio: { echoCancellation: true, noiseSuppression: true },
		video: false,
	});
	assert.deepEqual(requests[1], {
		audio: { echoCancellation: true, noiseSuppression: true },
		video: {
			facingMode: 'user',
			width: { ideal: 640, max: 640 },
			height: { ideal: 480, max: 480 },
			frameRate: { ideal: 20, max: 24 },
		},
	});
});

test('requestCallMedia propagates browser permission denials', async () => {
	const { requestCallMedia } = await import('../../resources/js/call-media-controls.mjs');
	const denial = Object.assign(new Error('permission denied'), { name: 'NotAllowedError' });
	const mediaDevices = { getUserMedia: () => Promise.reject(denial) };

	await assert.rejects(requestCallMedia(mediaDevices, 'video'), error => error === denial);
});
