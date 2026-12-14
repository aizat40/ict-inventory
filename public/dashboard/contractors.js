const dialog = document.querySelector('.contractor-dialog[open][data-return]');

if (dialog) {
    dialog.removeAttribute('open');
    dialog.showModal();
    dialog.querySelector('[aria-invalid="true"]')?.focus();
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        location.assign(dialog.dataset.return);
    });

    const form = dialog.querySelector('form');
    form?.addEventListener('submit', event => {
        const submit = form.querySelector('button[type="submit"]');
        if (submit.disabled) {
            event.preventDefault();
            return;
        }
        submit.disabled = true;
        submit.dataset.label = submit.textContent;
        submit.textContent = 'Working…';
    });
    window.addEventListener('pageshow', () => {
        const submit = form?.querySelector('button[type="submit"]');
        if (submit?.dataset.label) {
            submit.textContent = submit.dataset.label;
            submit.disabled = false;
        }
    });
} else if (location.hash) {
    document.getElementById(location.hash.slice(1))?.focus();
}
