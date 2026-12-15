const label = document.getElementById('asset-label');
const size = document.getElementById('label-size');
const button = document.getElementById('label-print');
const status = document.getElementById('label-status');
const qr = label.querySelector('.label-qr');
const logo = label.querySelector('.label-logo');
const content = label.querySelector('.label-content');
const options = [...document.querySelectorAll('[data-label-option]')];
const dimensions = { small: '50mm 30mm', standard: '60mm 40mm', large: '80mm 50mm' };
const identifiers = options.filter(input => ['serial', 'running'].includes(input.dataset.labelOption));

function refresh(notice = '') {
    label.dataset.size = size.value;
    document.getElementById('label-page-size').textContent = `@page { size: ${dimensions[size.value]}; margin: 0; }`;
    for (const input of options) label.querySelector(`[data-label-field="${input.dataset.labelOption}"]`).hidden = !input.checked;
    const fit = content.scrollHeight <= content.clientHeight && content.scrollWidth <= content.clientWidth;
    const waiting = !qr.complete || (!logo.hidden && !logo.complete);
    const loaded = qr.naturalWidth > 0 && (logo.hidden || logo.naturalWidth > 0);
    label.dataset.printable = String(!waiting && loaded && fit);
    button.disabled = label.dataset.printable !== 'true';
    status.textContent = waiting ? 'Loading label images…'
        : !loaded ? 'An image could not load. Reload the page, or hide the logo if it failed to load.'
        : !fit ? 'Choose a larger label or hide optional information to fit the text.'
        : notice;
}

for (const input of options) {
    input.addEventListener('change', () => {
        if (!identifiers.some(identifier => identifier.checked)) {
            input.checked = true;
            refresh('Keep at least one asset identifier visible.');
        } else refresh();
    });
}
size.addEventListener('change', () => refresh());
for (const image of [qr, logo]) {
    image.addEventListener('load', () => refresh());
    image.addEventListener('error', () => refresh());
}
window.addEventListener('beforeprint', () => refresh());
button.addEventListener('click', () => {
    refresh();
    if (!button.disabled) window.print();
});
const cancel = document.querySelector('[data-cancel-label]');
if (window.parent === window) {
    cancel.hidden = true;
} else {
    const closeLabel = () => window.parent.postMessage({ type: 'close-asset-label' }, window.location.origin);
    cancel.addEventListener('click', closeLabel);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            event.preventDefault();
            closeLabel();
        }
    });
}
refresh();
