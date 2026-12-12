const agency = document.querySelector('#field-agency');
if (agency) {
    const datalist = document.querySelector('#agency-options');
    if (datalist) {
        const options = [...datalist.options].map(option => option.value);
        agency.addEventListener('change', () => {
            if (agency.value && !options.some(option => option.toLowerCase() === agency.value.trim().toLowerCase())) {
                options.push(agency.value.trim());
                const option = document.createElement('option');
                option.value = agency.value.trim();
                datalist.appendChild(option);
            }
        });
    }
}
