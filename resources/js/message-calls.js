const chatPanel = document.getElementById('message-chat-panel');
const callOverlay = document.getElementById('message-call-overlay');

if (chatPanel && callOverlay) {
	const callTitle = callOverlay.querySelector('#message-call-title');
	const callStatus = callOverlay.querySelector('#message-call-status');
	const audioState = callOverlay.querySelector('#message-call-audio-state');
	const videoStage = callOverlay.querySelector('#message-call-stage');
	const localVideo = callOverlay.querySelector('#message-call-local-video');
	const remoteVideo = callOverlay.querySelector('#message-call-remote-video');
	const remoteAudio = callOverlay.querySelector('#message-call-remote-audio');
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
		networkNote: callOverlay.dataset.labelNetworkNote,
	};
	const iceServers = [
		{ urls: 'stun:stun.l.google.com:19302' },
		{ urls: 'stun:stun.cloudflare.com:3478' },
	];
	const sleep = (milliseconds) => new Promise((resolve) => window.setTimeout(resolve, milliseconds));
	let activeCall = null;
	let incomingPollFailures = 0;

	const callUrl = (template, marker, value) => template.replace(marker, encodeURIComponent(value));

	const requestJson = async (url, method = 'GET', payload = null) => {
		const headers = {
			Accept: 'application/json',
			'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
			'X-Requested-With': 'XMLHttpRequest',
		};
		const options = { method, credentials: 'same-origin', headers };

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

	const setVisibleActions = (names) => {
		Object.entries(actions).forEach(([name, button]) => {
			button.hidden = !names.includes(name);
			button.disabled = false;
		});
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
		activeCall = state;
		callTitle.textContent = title;
		callStatus.textContent = status;
		callOverlay.hidden = false;
		audioState.hidden = state.mediaType === 'video' && state.phase !== 'incoming';
		videoStage.hidden = state.mediaType !== 'video' || state.phase === 'incoming';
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
				setCallStatus(state, labels.networkNote || labels.callFailed);
			}
		};
		connection.oniceconnectionstatechange = () => {
			if (activeCall === state && !state.finished && !state.ending && connection.iceConnectionState === 'failed') {
				setCallStatus(state, labels.networkNote || labels.callFailed);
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
			finishLocally(state);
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
			return await navigator.mediaDevices.getUserMedia({
				audio: { echoCancellation: true, noiseSuppression: true },
				video: state.mediaType === 'video' ? { facingMode: 'user' } : false,
			});
		} catch (error) {
			if (error.name === 'NotAllowedError' || error.name === 'NotFoundError' || error.name === 'SecurityError') {
				throw new Error(labels.permissionError);
			}
			throw error;
		}
	};

	const startCall = async (mediaType) => {
		if (activeCall || chatPanel.hidden || !chatPanel.dataset.participantId) {
			return;
		}

		const state = createCallState(
			'caller',
			mediaType,
			chatPanel.dataset.participantId,
			chatPanel.dataset.participantName || '',
		);
		displayCall(
			state,
			mediaType === 'video' ? labels.videoCall : labels.voiceCall,
			`${labels.calling} ${state.participantName}`,
		);
		setVisibleActions(['cancel']);

		try {
			state.localStream = await getCallMedia(state);
			if (activeCall !== state || state.finished || state.ending) {
				state.localStream.getTracks().forEach((track) => track.stop());
				return;
			}

			showLocalStream(state);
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

			if (activeCall !== state || state.finished || state.ending) {
				await requestJson(
					callUrl(callOverlay.dataset.statusUrlTemplate, '__CALL__', state.callId),
					'PATCH',
					{ status: 'cancelled' },
				);
				return;
			}

			state.phase = 'outgoing';
			flushLocalCandidates(state);
			setCallStatus(state, `${labels.calling} ${state.participantName}`);
			setVisibleActions(['cancel']);
			void pollCall(state);
		} catch (error) {
			if (activeCall !== state || state.finished) {
				console.error('Failed to finish a call that was cancelled while starting:', error);
				return;
			}

			console.error('Unable to start a peer-to-peer call:', error);
			stopMedia(state);
			state.phase = 'failed';
			setCallStatus(state, error.message || labels.callFailed);
			setVisibleActions(['cancel']);
		}
	};

	const answerCall = async (state) => {
		if (activeCall !== state || state.role !== 'callee' || state.phase !== 'incoming') {
			return;
		}

		state.phase = 'answering';
		setVisibleActions([]);
		setCallStatus(state, labels.connecting);

		try {
			state.localStream = await getCallMedia(state);
			if (activeCall !== state || state.finished || state.ending) {
				state.localStream.getTracks().forEach((track) => track.stop());
				return;
			}

			showLocalStream(state);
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
			setVisibleActions(['hangup']);
			flushLocalCandidates(state);
		} catch (error) {
			if (activeCall !== state || state.finished) {
				return;
			}

			if (error.status === 404 || error.status === 410) {
				finishLocally(state);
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

	const endCall = async (state, status) => {
		if (activeCall !== state || state.ending) {
			return;
		}

		state.ending = true;
		stopMedia(state);
		setVisibleActions([]);
		try {
			if (state.callId) {
				await requestJson(
					callUrl(callOverlay.dataset.statusUrlTemplate, '__CALL__', state.callId),
					'PATCH',
					{ status },
				);
			}
			finishLocally(state);
		} catch (error) {
			if ([403, 404, 409, 410].includes(error.status)) {
				finishLocally(state);
				return;
			}

			console.error('Failed to end the peer-to-peer call:', error);
			state.ending = false;
			setCallStatus(state, error.message || labels.callFailed);
			setVisibleActions([state.role === 'caller' ? 'cancel' : 'hangup']);
		}
	};

	const showIncomingCall = (call) => {
		if (activeCall) {
			return;
		}

		const state = createCallState('callee', call.media_type, '', call.caller_name || '');
		state.callId = call.id;
		displayCall(
			state,
			call.media_type === 'video' ? labels.videoCall : labels.voiceCall,
			`${labels.incomingCall} ${state.participantName}`,
		);
		setVisibleActions(['answer', 'decline']);
		void pollCall(state);
	};

	const pollIncomingCalls = async () => {
		while (true) {
			if (!activeCall) {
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

			await sleep(3000);
		}
	};

	chatPanel.querySelectorAll('[data-message-call-start]').forEach((button) => {
		button.addEventListener('click', () => {
			void startCall(button.dataset.messageCallStart);
		});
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
			default:
				break;
		}
	});

	void pollIncomingCalls();
}
