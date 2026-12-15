import { BrowserQRCodeReader } from '@zxing/browser';
import { NotFoundException, ChecksumException, FormatException } from '@zxing/library';
import { assetDestination } from './asset-scanner-payload.js';
import { cameraSession } from './asset-scanner-camera.js';

const page = document.querySelector('[data-scanner]');
const select = selector => page.querySelector(selector);
const preview = select('video');
const start = select('[data-start]');
const stop = select('[data-stop]');
const change = select('[data-switch]');
const torch = select('[data-torch]');
const cameraStatus = select('[data-camera-status]');
const lookupStatus = select('[data-lookup-status]');
const dropzone = select('[data-dropzone]');
const filename = select('[data-filename]');
const reader = new BrowserQRCodeReader();
const camera = cameraSession(options => navigator.mediaDevices.getUserMedia(options));
const canvas = document.createElement('canvas');
const context = canvas.getContext('2d', { willReadFrequently: true });
let activeTrack, cameras = [], frameTimer, permissionTimer, generation = 0, imageGeneration = 0;
let navigating = false, torchOn = false;

function stopCamera(message = 'Camera is off.') {
    generation++;
    clearTimeout(permissionTimer);
    clearTimeout(frameTimer);
    camera.stop();
    preview.srcObject = null;
    activeTrack = null;
    torchOn = false;
    torch.setAttribute('aria-pressed', 'false');
    delete page.dataset.active;
    change.hidden = torch.hidden = true;
    start.disabled = camera.pending;
    stop.disabled = true;
    cameraStatus.textContent = message;
}

function accept(payload, feedback) {
    if (navigating) return;
    const destination = assetDestination(payload, page.dataset.assetPrefix);
    if (!destination) {
        feedback.textContent = 'This QR Code is not a valid StockSync IT asset code.';
        return;
    }
    navigating = true;
    stopCamera('Opening Asset Details…');
    location.assign(destination);
}

function readFrame(source, width, height) {
    const scale = Math.min(1, 1280 / Math.max(width, height));
    canvas.width = Math.max(1, Math.round(width * scale));
    canvas.height = Math.max(1, Math.round(height * scale));
    context.drawImage(source, 0, 0, canvas.width, canvas.height);
    try {
        return reader.decodeFromCanvas(canvas).getText();
    } catch (error) {
        if (error instanceof NotFoundException || error instanceof ChecksumException || error instanceof FormatException) return null;
        throw error;
    }
}

function scan(request) {
    if (request !== generation || navigating) return;
    try {
        if (preview.readyState >= 2 && preview.videoWidth) {
            const result = readFrame(preview, preview.videoWidth, preview.videoHeight);
            if (result) accept(result, cameraStatus);
        }
        if (request === generation && !navigating) frameTimer = setTimeout(() => scan(request), 180);
    } catch {
        stopCamera('Camera scanning stopped. Restart the camera or use a QR image.');
    }
}

async function startCamera(deviceId) {
    if (camera.pending || navigating) return;
    if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
        stopCamera('Camera access needs a supported browser and secure HTTPS. Use a QR image or enter the asset URL.');
        return;
    }
    stopCamera('Waiting for camera access…');
    imageGeneration++;
    const request = generation;
    start.disabled = true;
    stop.disabled = false;
    permissionTimer = setTimeout(() => {
        if (request === generation) {
            stopCamera('Camera did not start. Respond to the browser prompt, or use a QR image or manual lookup.');
        }
    }, 18000);
    try {
        const stream = await camera.start(deviceId ? { deviceId: { exact: deviceId } } : { facingMode: { ideal: 'environment' } });
        if (!stream || request !== generation || navigating) return;
        activeTrack = stream.getVideoTracks()[0];
        activeTrack.addEventListener('ended', () => {
            if (request === generation) stopCamera('Camera disconnected. Restart it or use a QR image.');
        }, { once: true });
        preview.srcObject = stream;
        await preview.play();
        if (request !== generation) return;
        clearTimeout(permissionTimer);
        page.dataset.active = '';
        cameraStatus.textContent = 'Camera active. Align the asset QR Code within the frame.';
        torch.hidden = activeTrack.getCapabilities?.().torch !== true || !activeTrack.applyConstraints;
        scan(request);
        const devices = await navigator.mediaDevices.enumerateDevices?.().catch(() => []);
        if (request !== generation) return;
        cameras = (devices ?? []).filter(device => device.kind === 'videoinput' && device.deviceId);
        change.hidden = new Set(cameras.map(device => device.deviceId)).size < 2;
    } catch (error) {
        if (request !== generation) return;
        const messages = {
            NotAllowedError: 'Camera permission was denied or dismissed. Allow access in browser settings or use a QR image.',
            NotFoundError: 'No camera was found. Connect a camera or use a QR image.',
            NotReadableError: 'The camera may be in use. Close other camera apps and retry.',
            OverconstrainedError: 'The selected camera is unavailable. Try again with the default camera.',
        };
        stopCamera(messages[error.name] ?? 'Could not start the camera. Retry or use a QR image.');
    } finally {
        if (!camera.pending && !activeTrack) start.disabled = false;
    }
}

start.addEventListener('click', () => startCamera());
stop.addEventListener('click', () => stopCamera());
change.addEventListener('click', () => {
    const current = cameras.findIndex(device => device.deviceId === activeTrack?.getSettings().deviceId);
    startCamera(cameras[(current + 1) % cameras.length]?.deviceId);
});
torch.addEventListener('click', async () => {
    const track = activeTrack;
    if (!track) return;
    torch.disabled = true;
    try {
        await track.applyConstraints({ advanced: [{ torch: !torchOn }] });
        if (track === activeTrack) {
            torchOn = !torchOn;
            torch.setAttribute('aria-pressed', String(torchOn));
        }
    } catch {
        if (track === activeTrack) cameraStatus.textContent = 'Flashlight could not be changed.';
    } finally {
        torch.disabled = false;
    }
});

select('[data-manual]').addEventListener('submit', event => {
    event.preventDefault();
    accept(select('#scanner-lookup').value, lookupStatus);
});
select('#scanner-image').addEventListener('change', async event => {
    const file = event.target.files[0];
    event.target.value = '';
    if (!file || navigating) return;
    filename.textContent = file.name;
    const operation = ++imageGeneration;
    if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type) || file.size > 10 * 1024 * 1024) {
        lookupStatus.textContent = 'Choose a PNG, JPEG or WebP image up to 10 MB.';
        return;
    }
    stopCamera();
    lookupStatus.textContent = 'Reading QR image…';
    const url = URL.createObjectURL(file);
    try {
        const image = new Image();
        image.src = url;
        await image.decode();
        if (operation !== imageGeneration || navigating) return;
        const result = readFrame(image, image.naturalWidth, image.naturalHeight);
        if (result) accept(result, lookupStatus);
        else lookupStatus.textContent = 'No readable QR Code was found. Try another image.';
    } catch {
        if (operation === imageGeneration && !navigating) lookupStatus.textContent = 'This image could not be read. Try another file.';
    } finally {
        URL.revokeObjectURL(url);
    }
});

dropzone.addEventListener('keydown', event => {
    if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        select('#scanner-image').click();
    }
});
for (const name of ['dragenter', 'dragover']) {
    dropzone.addEventListener(name, event => {
        event.preventDefault();
        dropzone.dataset.dragging = '';
    });
}
for (const name of ['dragleave', 'drop']) {
    dropzone.addEventListener(name, event => {
        event.preventDefault();
        delete dropzone.dataset.dragging;
    });
}
dropzone.addEventListener('drop', event => {
    const file = event.dataTransfer.files[0];
    if (!file) return;
    const transfer = new DataTransfer();
    transfer.items.add(file);
    select('#scanner-image').files = transfer.files;
    select('#scanner-image').dispatchEvent(new Event('change', { bubbles: true }));
});

function leave() {
    imageGeneration++;
    stopCamera();
}

window.addEventListener('pagehide', leave);
window.addEventListener('pageshow', () => { navigating = false; });
document.addEventListener('visibilitychange', () => { if (document.hidden) leave(); });
document.querySelectorAll('#sidebar a, #sidebar form, header form').forEach(link => link.addEventListener('click', leave));
document.querySelectorAll('#sidebar form, header form').forEach(form => form.addEventListener('submit', leave));
