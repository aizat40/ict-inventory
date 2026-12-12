const inventoryDialog = document.querySelector('.inventory-dialog');
const typeSelect = inventoryDialog?.querySelector('#register-device-type');
const contractorSelect = inventoryDialog?.querySelector('#register-contractor');

function filterDependentOptions(parent, child, hint, chooseParent, noOptions, reset) {
    let matches = 0;
    for (const option of child.options) {
        if (!option.value) continue;
        const visible = option.dataset.parent === parent.value;
        option.hidden = !visible;
        option.disabled = !visible;
        if (visible) matches++;
    }
    if (reset || child.selectedOptions[0]?.disabled) child.value = '';
    child.disabled = matches === 0;
    hint.textContent = parent.value ? (matches ? '' : noOptions) : chooseParent;
}

if (contractorSelect) {
    const project = inventoryDialog.querySelector('#register-project');
    const hint = inventoryDialog.querySelector('[data-project-hint]');
    const update = reset => filterDependentOptions(contractorSelect, project, hint, 'Choose a contractor first.', 'No projects are available for this contractor.', reset);
    update(false);
    contractorSelect.addEventListener('change', () => update(true));
}

if (typeSelect) {
    const model = inventoryDialog.querySelector('#register-model');
    const hint = inventoryDialog.querySelector('[data-model-hint]');
    const brand = inventoryDialog.querySelector('#derived-brand');
    const specs = inventoryDialog.querySelector('#hardware-specs');
    const addModel = inventoryDialog.querySelector('[data-add-model]');
    const updateBrand = () => { brand.value = model.selectedOptions[0]?.dataset.brand ?? ''; };
    const updateType = reset => {
        filterDependentOptions(typeSelect, model, hint, 'Choose a device type first.', 'No models have been registered for this device type.', reset);
        const requiresSpecs = typeSelect.selectedOptions[0]?.dataset.specs === 'yes';
        specs.hidden = !requiresSpecs;
        specs.disabled = !requiresSpecs;
        for (const field of specs.querySelectorAll('input')) {
            field.required = requiresSpecs;
            if (!requiresSpecs) field.value = '';
        }
        if (addModel) {
            const url = new URL(addModel.href);
            url.searchParams.set('selected_type', typeSelect.value);
            addModel.href = url;
        }
        updateBrand();
    };
    updateType(false);
    typeSelect.addEventListener('change', () => updateType(true));
    model.addEventListener('change', updateBrand);
}

inventoryDialog?.querySelector('[data-inventory-errors]')?.focus();
