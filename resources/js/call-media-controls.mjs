export const requestCallMedia = (mediaDevices, mediaType) => {
	if (typeof mediaDevices?.getUserMedia !== 'function') {
		throw new Error('Media capture is unavailable.');
	}

	return mediaDevices.getUserMedia({
		audio: { echoCancellation: true, noiseSuppression: true },
		video: mediaType === 'video'
			? {
				facingMode: 'user',
				width: { ideal: 640, max: 640 },
				height: { ideal: 480, max: 480 },
				frameRate: { ideal: 20, max: 24 },
			}
			: false,
	});
};

export const setMicrophoneEnabled = (stream, enabled) => {
	const audioTracks = stream?.getAudioTracks?.() ?? [];
	audioTracks.forEach((track) => {
		track.enabled = enabled;
	});

	return audioTracks.length > 0;
};
