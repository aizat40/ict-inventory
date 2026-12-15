const qrDialog = document.getElementById('asset-qr-dialog');
const labelDialog = document.getElementById('asset-label-dialog');

if (qrDialog && labelDialog) {
    const status = qrDialog.querySelector('[data-qr-status]');
    const fields = qrDialog.querySelectorAll('[data-qr-field]');
    const links = qrDialog.querySelectorAll('[data-qr-link]');
    let preview = qrDialog.querySelector('[data-qr-image]');
    let opener;
    let pendingImage;
    let startedOnBackdrop = false;
    const labelFrame = labelDialog.querySelector('[data-label-frame]');
    const labelOpener = qrDialog.querySelector('[data-open-label]');
    let inventoryOpener;
    let labelBackdropPressed = false;

    function closeLabel() {
        if (labelDialog.open) labelDialog.close();
    }

    labelOpener.addEventListener('click', () => {
        const url = labelOpener.dataset.url;
        if (!url || !qrDialog.open || labelDialog.open) return;
        inventoryOpener = opener;
        qrDialog.close();
        labelFrame.src = url;
        labelDialog.showModal();
    });
    labelDialog.querySelector('[data-close-label]').addEventListener('click', closeLabel);
    labelDialog.addEventListener('pointerdown', event => {
        labelBackdropPressed = isBackdrop(event, labelDialog);
    });
    labelDialog.addEventListener('click', event => {
        if (labelBackdropPressed && isBackdrop(event, labelDialog)) closeLabel();
        labelBackdropPressed = false;
    });
    labelDialog.addEventListener('close', () => {
        labelFrame.removeAttribute('src');
        inventoryOpener?.focus();
        inventoryOpener = null;
    });
    window.addEventListener('message', event => {
        if (event.origin === window.location.origin && event.source === labelFrame.contentWindow
            && event.data?.type === 'close-asset-label') closeLabel();
    });

    function isBackdrop(event, dialog = qrDialog) {
        if (event.target !== dialog) return false;
        const { left, right, top, bottom } = dialog.getBoundingClientRect();
        return event.clientX < left || event.clientX >= right || event.clientY < top || event.clientY >= bottom;
    }

    qrDialog.addEventListener('pointerdown', event => {
        startedOnBackdrop = isBackdrop(event);
    });

    qrDialog.addEventListener('click', event => {
        if (startedOnBackdrop && isBackdrop(event)) qrDialog.close();
        startedOnBackdrop = false;
    });

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-asset-qr-url]');
        if (!button || qrDialog.open || labelDialog.open) return;

        opener = button;
        for (const link of links) {
            const url = button.getAttribute('data-qr-' + link.dataset.qrLink);
            if (link === labelOpener) {
                link.hidden = !url;
                if (url) link.dataset.url = url;
                continue;
            }
            link.hidden = !url;
            if (url) link.href = url;
        }
        for (const field of fields) {
            field.textContent = button.dataset[field.dataset.qrField] ?? '';
        }

        status.textContent = 'Loading QR code…';
        preview.hidden = true;
        qrDialog.showModal();

        const image = preview.cloneNode(false);
        image.removeAttribute('src');
        preview.replaceWith(image);
        preview = image;
        pendingImage = image;
        image.onload = () => {
            if (pendingImage !== image || !qrDialog.open) return;
            image.hidden = false;
            status.textContent = 'QR code ready.';
        };
        image.onerror = () => {
            if (pendingImage !== image || !qrDialog.open) return;
            status.textContent = 'The QR code could not be loaded. Close this dialog and try again.';
        };
        image.src = button.dataset.assetQrUrl;
    });

    qrDialog.addEventListener('close', () => {
        if (qrDialog.open) return;
        pendingImage = null;
        startedOnBackdrop = false;
        preview.onload = preview.onerror = null;
        preview.removeAttribute('src');
        preview.hidden = true;
        status.textContent = '';
        for (const field of fields) field.textContent = '';
        for (const link of links) {
            link.hidden = true;
            link.removeAttribute('href');
            if (link === labelOpener) delete link.dataset.url;
        }
        if (!labelDialog.open) opener?.focus();
        opener = null;
    });
}
