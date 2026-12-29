document.addEventListener('DOMContentLoaded', function() {
    const priceTypeSelect = document.getElementById('priceType');
    const billingCycleField = document.getElementById('billingCycle');
    const perUnitFields = document.getElementById('perUnitFields');
    const flatRateFields = document.getElementById('flatRateFields');
    const perNightFields = document.getElementById('perNightFields');
    const perItemFields = document.getElementById('perItemFields');
    const capacityField = document.getElementById('capacity');
    const capacityFieldGroup = document.getElementById('capacityFieldGroup');
    const quantityNightFieldInput = document.getElementById('quantity_night');
    const quantityItemFieldInput = document.getElementById('quantity_item');

    const commonRequiredFields = ['name', 'base_price', 'price_type', 'billing_cycle'];
    const priceTypeRequirements = {
        'per_unit': ['capacity'],
        'per_item': ['quantity_item'],
        'per_night': [],
        'flat_rate': []
    };

    function hideAll() {
        perUnitFields.classList.remove('visible');
        flatRateFields.classList.remove('visible');
        perNightFields.classList.remove('visible');
        perItemFields.classList.remove('visible');
    }

    function toggleConditionalFields() {
        hideAll();
        billingCycleField.disabled = false;

        switch (priceTypeSelect.value) {
            case 'per_unit':
                perUnitFields.classList.add('visible');
                break;
            case 'flat_rate':
                flatRateFields.classList.add('visible');
                break;
            case 'per_night':
                perNightFields.classList.add('visible');
                if (quantityNightFieldInput) quantityNightFieldInput.required = false;
                break;
            case 'per_item':
                perItemFields.classList.add('visible');
                break;
        }

        handleCapacityVisibility();
    }

    function handleCapacityVisibility() {
        if (priceTypeSelect.value === 'per_unit' && billingCycleField.value === 'per_day') {
            capacityFieldGroup.style.display = 'none';
            capacityField.value = '1';
            capacityField.required = false;
        } else if (priceTypeSelect.value === 'per_unit') {
            capacityFieldGroup.style.display = 'block';
            capacityField.required = true;
        }
    }

    function validateOnSubmit(e) {
        const currentPriceType = priceTypeSelect.value;
        const requiredFields = [...commonRequiredFields, ...priceTypeRequirements[currentPriceType]];
        let isValid = true;

        requiredFields.forEach(id => {
            const field = document.getElementById(id);
            if (field && !field.disabled && field.offsetParent !== null) {
                const hasValue = field.value && String(field.value).trim() !== '';
                if (!hasValue) {
                    isValid = false;
                    field.style.borderColor = '#dc2626';
                    if (!field.nextElementSibling || !field.nextElementSibling.classList.contains(
                            'error-message')) {
                        const s = document.createElement('span');
                        s.className = 'error-message';
                        s.textContent = 'This field is required';
                        field.parentNode.appendChild(s);
                    }
                } else {
                    field.style.borderColor = '#cbd5e1';
                    if (field.nextElementSibling && field.nextElementSibling.classList.contains(
                            'error-message')) {
                        field.nextElementSibling.remove();
                    }
                }
            }
        });

        if (!isValid) {
            e.preventDefault();
            const firstError = document.querySelector('.error-message');
            if (firstError) firstError.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
        }
    }

    toggleConditionalFields();
    priceTypeSelect.addEventListener('change', toggleConditionalFields);
    billingCycleField.addEventListener('change', handleCapacityVisibility);
    document.getElementById('addonForm').addEventListener('submit', validateOnSubmit);
});
