const userDialog = document.querySelector('.user-dialog');
const roleSelect = userDialog?.querySelector('#user-role');

if (roleSelect) {
    const contractorField = userDialog.querySelector('[data-contractor-field]');
    const contractorSelect = contractorField.querySelector('select');
    const adminNotice = userDialog.querySelector('[data-admin-notice]');
    const userNotice = userDialog.querySelector('[data-user-notice]');

    const updateRoleFields = () => {
        const contractorRole = roleSelect.value === 'contractor_admin';
        contractorField.hidden = !contractorRole;
        contractorSelect.disabled = !contractorRole;
        contractorSelect.required = contractorRole;
        if (!contractorRole) contractorSelect.value = '';
        adminNotice.hidden = roleSelect.value !== 'super_admin';
        userNotice.hidden = roleSelect.value !== 'user';
    };

    updateRoleFields();
    roleSelect.addEventListener('change', updateRoleFields);
}

userDialog?.querySelector('[data-error-summary]')?.focus();

document.querySelectorAll('[data-toggle-password]').forEach(button => {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    button.addEventListener('click', () => {
        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(reveal));
    });
});

if (!userDialog && location.hash) {
    const trigger = document.getElementById(location.hash.slice(1));
    const actions = trigger?.closest('.user-actions');
    if (actions) {
        actions.open = true;
        trigger.focus();
    }
}
