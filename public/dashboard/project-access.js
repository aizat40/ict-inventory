const editor = document.querySelector('#permission-editor');

if (editor) {
    const options = document.querySelector('#permission-options');
    const saveButton = document.querySelector('#save-permissions');
    const resetButton = document.querySelector('#reset-permissions');
    const pending = document.querySelector('#permission-pending');
    const feedback = document.querySelector('#permission-feedback');
    const confirmation = document.querySelector('#permission-confirm');
    const baseline = new Set(JSON.parse(editor.dataset.assigned).map(String));
    const draft = new Set(baseline);
    let filterRequest;
    let saving = false;
    let confirmedAction;
    let discardAction;

    function changes() {
        return {
            grant: [...draft].filter(id => !baseline.has(id)),
            revoke: [...baseline].filter(id => !draft.has(id)),
        };
    }

    function paint() {
        for (const checkbox of options.querySelectorAll('[data-project]')) {
            const id = checkbox.dataset.project;
            const restricted = checkbox.hasAttribute('data-restricted');
            const assigned = baseline.has(id);
            checkbox.checked = draft.has(id);
            checkbox.disabled = restricted && !assigned && !checkbox.checked;
            checkbox.closest('label').querySelector('[data-project-state]').textContent =
                assigned && !checkbox.checked ? 'Pending removal' :
                !assigned && checkbox.checked ? 'Pending grant' :
                restricted ? 'Restricted' : assigned ? 'Assigned' : 'Available';
        }
        const {grant, revoke} = changes();
        pending.textContent = grant.length + ' to grant · ' + revoke.length + ' to revoke · ' + draft.size + ' selected';
        saveButton.disabled = saving || (!grant.length && !revoke.length);
        resetButton.disabled = saveButton.disabled;
    }

    function dirty() {
        const {grant, revoke} = changes();
        return grant.length > 0 || revoke.length > 0;
    }

    function confirm(title, message, label, action, discard = null) {
        confirmation.querySelector('#confirmation-title').textContent = title;
        confirmation.querySelector('#confirmation-message').textContent = message;
        confirmation.querySelector('[data-confirm-action]').textContent = label;
        confirmation.querySelector('[data-confirm-discard]').hidden = !discard;
        confirmedAction = action;
        discardAction = discard;
        confirmation.showModal();
    }

    confirmation.querySelector('[data-confirm-cancel]').onclick = () => confirmation.close();
    confirmation.querySelector('[data-confirm-action]').onclick = () => {
        confirmation.close();
        confirmedAction();
    };
    confirmation.querySelector('[data-confirm-discard]').onclick = () => {
        confirmation.close();
        discardAction?.();
    };

    async function filter(url) {
        filterRequest?.abort();
        const request = new AbortController();
        filterRequest = request;
        options.setAttribute('aria-busy', 'true');
        feedback.textContent = 'Loading projects…';
        try {
            const response = await fetch(url, {signal: request.signal});
            if (!response.ok) throw new Error();
            const fragment = new DOMParser().parseFromString(await response.text(), 'text/html')
                .querySelector('[data-permission-fragment]');
            if (!fragment) throw new Error();
            options.replaceChildren(fragment);
            paint();
            const heading = options.querySelector('h2');
            heading.tabIndex = -1;
            heading.focus({preventScroll: true});
            feedback.textContent = '';
        } catch (error) {
            if (!request.signal.aborted) feedback.textContent = 'Projects could not be loaded. Try again.';
        } finally {
            if (filterRequest === request) options.removeAttribute('aria-busy');
        }
    }

    async function save(destination) {
        if (saving || !dirty()) return;
        saving = true;
        options.inert = true;
        paint();
        feedback.textContent = 'Saving permissions…';

        try {
            const response = await fetch(editor.dataset.url, {
                method: 'PATCH',
                headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': editor.dataset.csrf},
                body: JSON.stringify({...changes(), revision: editor.dataset.revision}),
            });
            const result = await response.json();
            if (!response.ok) {
                feedback.textContent = result.message || 'Permissions could not be saved.';
                return;
            }
            sessionStorage.setItem('project-access-feedback', 'Permissions saved. ' + result.granted + ' granted, ' + result.revoked + ' revoked.');
            baseline.clear();
            draft.forEach(id => baseline.add(id));
            location.assign(destination);
        } catch {
            feedback.textContent = 'Permissions could not be saved. Try again.';
        } finally {
            saving = false;
            options.inert = false;
            paint();
        }
    }

    options.addEventListener('change', event => {
        const checkbox = event.target.closest('[data-project]');
        if (!checkbox) return;
        if (checkbox.checked) draft.add(checkbox.dataset.project);
        else draft.delete(checkbox.dataset.project);
        paint();
    });

    options.addEventListener('submit', event => {
        if (!event.target.matches('[data-project-filter]')) return;
        event.preventDefault();
        const url = new URL(event.target.action);
        url.search = new URLSearchParams(new FormData(event.target));
        filter(url);
    });

    options.addEventListener('click', event => {
        const link = event.target.closest('[data-options-link]');
        const select = event.target.closest('[data-select-visible]');
        const clear = event.target.closest('[data-clear-visible]');
        const revoke = event.target.closest('[data-revoke-all]');
        if (link) {
            event.preventDefault();
            filter(link.href);
        }
        if (select || clear) {
            let affected = 0;
            for (const checkbox of options.querySelectorAll('[data-project]:not(:disabled)')) {
                const id = checkbox.dataset.project;
                if (select && !checkbox.hasAttribute('data-restricted') && !draft.has(id)) {
                    draft.add(id);
                    affected++;
                } else if (clear && draft.delete(id)) {
                    affected++;
                }
            }
            feedback.textContent = affected + ' visible selections changed.';
            paint();
        }
        if (revoke) {
            const name = document.querySelector('#permission-title').textContent;
            confirm('Revoke all access', 'Remove all ' + baseline.size + ' saved project permissions for ' + name + '? This removes access to associated ICT hardware and clears pending grants.', 'Mark All for Removal', () => {
                draft.clear();
                paint();
            });
        }
    });

    resetButton.onclick = () => {
        draft.clear();
        baseline.forEach(id => draft.add(id));
        feedback.textContent = 'Pending changes discarded.';
        paint();
    };

    saveButton.onclick = () => {
        const {revoke} = changes();
        if (revoke.length) {
            const name = document.querySelector('#permission-title').textContent;
            confirm('Confirm revocation', name + ' will no longer be able to view ' + revoke.length + ' selected projects or their associated ICT hardware records.', 'Save Permissions', () => save(editor.dataset.workspace));
        } else {
            save(editor.dataset.workspace);
        }
    };

    document.querySelector('.user-pane').addEventListener('click', event => {
        const link = event.target.closest('a');
        if (!link || !dirty() || event.ctrlKey || event.metaKey || event.shiftKey) return;
        event.preventDefault();
        if (saving) return;
        confirm('Unsaved permission changes', 'Save or discard the pending changes before leaving this account.', 'Save and Continue', () => save(link.href), () => {
            draft.clear();
            baseline.forEach(id => draft.add(id));
            location.assign(link.href);
        });
    });

    window.addEventListener('beforeunload', event => {
        if (dirty()) event.preventDefault();
    });
    const notice = sessionStorage.getItem('project-access-feedback');
    if (notice) {
        feedback.textContent = notice;
        sessionStorage.removeItem('project-access-feedback');
    }
    paint();
}
