export const requestCallMedia = (mediaDevices, mediaType) => {
	if (typeof mediaDevices?.getUserMedia !== 'function') {
		throw new Error('Media capture is unavailable.');
	}

	return mediaDevices.getUserMedia({
		audio: { echoCancellation: true, noiseSuppression: true },
		video: mediaType === 'video' ? { facingMode: 'user' } : false,
	});
};

export const setMicrophoneEnabled = (stream, enabled) => {
	const audioTracks = stream?.getAudioTracks?.() ?? [];
	audioTracks.forEach((track) => {
		track.enabled = enabled;
	});

	return audioTracks.length > 0;
};
