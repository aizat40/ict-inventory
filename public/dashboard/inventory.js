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
        filterDependentOptions(typeSelect, model, hint, 'Choose a device type first.', hint.dataset.noModels ?? 'No models have been registered for this device type.', reset);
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

const serialInput = inventoryDialog?.querySelector('#device-serial_number');
const confirmation = inventoryDialog?.querySelector('.serial-confirm');
if (serialInput && confirmation) {
    const warnedSerial = serialInput.value.trim().toLowerCase();
    const checkbox = confirmation.querySelector('input');
    serialInput.addEventListener('input', () => {
        const changed = serialInput.value.trim().toLowerCase() !== warnedSerial;
        confirmation.hidden = changed;
        checkbox.disabled = changed;
        if (changed) checkbox.checked = false;
    });
}

const projectSearch = document.querySelector('#inventory-project-search');
if (projectSearch) {
    const projectSelect = document.querySelector('#register-project');
    const hint = document.querySelector('[data-project-hint]');
    projectSearch.addEventListener('input', () => {
        const term = projectSearch.value.trim().toLowerCase();
        let matches = 0;
        for (const option of projectSelect.options) {
            if (!option.value) continue;
            const matchesSearch = option.textContent.toLowerCase().includes(term);
            option.hidden = !matchesSearch;
            option.disabled = !matchesSearch;
            if (matchesSearch) matches++;
        }
        if (projectSelect.selectedOptions[0]?.disabled) projectSelect.value = '';
        hint.textContent = matches ? '' : 'No projects match your search.';
    });
}

const inventoryFilterType = document.querySelector('#filter-type');
const inventoryFilterModel = document.querySelector('#filter-model');
if (inventoryFilterType && inventoryFilterModel?.querySelector('[data-parent]')) {
    const updateModels = () => {
        for (const option of inventoryFilterModel.options) {
            if (!option.value) continue;
            option.hidden = option.disabled = Boolean(inventoryFilterType.value && option.dataset.parent !== inventoryFilterType.value);
        }
        if (inventoryFilterModel.selectedOptions[0]?.disabled) inventoryFilterModel.value = '';
    };
    updateModels();
    inventoryFilterType.addEventListener('change', updateModels);
}

const userInventoryFilters = document.querySelector('[data-user-inventory-filters]');
if (userInventoryFilters) {
    const apply = userInventoryFilters.querySelector('button[type=submit]');
    userInventoryFilters.addEventListener('submit', () => {
        apply.disabled = true;
        apply.textContent = 'Applying filters…';
    });
    window.addEventListener('pageshow', () => {
        apply.disabled = false;
        apply.textContent = 'Apply filters';
    });

    for (const [parentName, childName] of [['contractor_id', 'project_id'], ['type_id', 'model_id']]) {
        const parent = userInventoryFilters.elements.namedItem(parentName);
        const child = userInventoryFilters.elements.namedItem(childName);
        const update = () => {
            for (const option of child.options) {
                if (!option.value) continue;
                option.hidden = option.disabled = Boolean(parent.value && parent.value !== option.dataset.parent);
            }
            if (child.selectedOptions[0]?.disabled) child.value = '';
        };
        update();
        parent.addEventListener('change', update);
    }
}
