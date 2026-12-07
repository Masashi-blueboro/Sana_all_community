const profilePathPattern = /^\/profile\/profile\/[1-9]\d*\/show\/?$/;
let scannerModulePromise;

const loadQrScanner = async () => {
	if (!scannerModulePromise) {
		scannerModulePromise = Promise.all([
			import('qr-scanner'),
			import('qr-scanner/qr-scanner-worker.min.js?url'),
		]).then(([scannerModule, workerModule]) => {
			scannerModule.default.WORKER_PATH = workerModule.default;
			return scannerModule.default;
		});
	}

	return scannerModulePromise;
};

const initProfileQr = () => {
	const dialog = document.getElementById('profile-qr-dialog');
	const canvas = dialog?.querySelector('[data-profile-qr-canvas]');
	const status = dialog?.querySelector('[data-profile-qr-status]');
	const download = dialog?.querySelector('[data-profile-qr-download]');

	if (!dialog || !canvas || !status || !download) {
		return;
	}

	document.querySelectorAll('[data-profile-qr-open]').forEach((button) => {
		button.addEventListener('click', async () => {
			const profileUrl = new URL(button.dataset.profileUrl, window.location.origin);
			if (!profilePathPattern.test(profileUrl.pathname)) {
				status.textContent = button.dataset.qrError;
				dialog.showModal();
				return;
			}

			status.textContent = '';
			download.hidden = true;
			dialog.showModal();

			try {
				const { default: QRCode } = await import('qrcode');
				await QRCode.toCanvas(canvas, profileUrl.pathname, { width: 256, margin: 2 });
				download.href = canvas.toDataURL('image/png');
				download.hidden = false;
			} catch {
				status.textContent = button.dataset.qrError;
			}
		});
	});
};

const initAccountQrScanner = () => {
	const dialog = document.getElementById('account-qr-scanner');
	const video = dialog?.querySelector('[data-qr-video]');
	const startButton = dialog?.querySelector('[data-qr-start]');
	const status = dialog?.querySelector('[data-qr-status]');

	if (!dialog || !video || !startButton || !status) {
		return;
	}

	let scanner = null;
	let pendingStart = false;

	document.querySelectorAll('[data-account-qr-open]').forEach((button) => {
		button.addEventListener('click', () => {
			status.textContent = '';
			dialog.showModal();
		});
	});

	startButton.addEventListener('click', async () => {
		if (pendingStart) {
			return;
		}

		pendingStart = true;
		startButton.disabled = true;
		status.textContent = '';

		try {
			const QrScanner = await loadQrScanner();
			if (!dialog.open) {
				return;
			}

			scanner = new QrScanner(video, (result) => {
				let profileUrl;
				try {
					const scannedUrl = new URL(result.data, window.location.origin);
					if (scannedUrl.origin !== window.location.origin || !profilePathPattern.test(scannedUrl.pathname)) {
						status.textContent = dialog.dataset.invalidQrMessage;
						return;
					}

					profileUrl = scannedUrl.pathname;
				} catch {
					status.textContent = dialog.dataset.invalidQrMessage;
					return;
				}

				scanner?.stop();
				dialog.close();
				window.location.assign(profileUrl);
			}, { returnDetailedScanResult: true });

			await scanner.start();
			status.textContent = '';
		} catch {
			scanner?.destroy();
			scanner = null;
			video.srcObject = null;
			status.textContent = dialog.dataset.cameraError;
		} finally {
			pendingStart = false;
			startButton.disabled = false;
		}
	});

	dialog.addEventListener('close', () => {
		scanner?.stop();
		scanner?.destroy();
		scanner = null;
		video.srcObject = null;
	});
};

document.addEventListener('DOMContentLoaded', () => {
	initProfileQr();
	initAccountQrScanner();
});
