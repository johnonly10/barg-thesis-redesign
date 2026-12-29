document.addEventListener('DOMContentLoaded', function() {
    const priceTypeSelect = document.getElementById('priceType');
    const billingCycleField = document.getElementById('billingCycle');
    const perUnitFields = document.getElementById('perUnitFields');
    const flatRateFields = document.getElementById('flatRateFields');
    const perNightFields = document.getElementById('perNightFields');
    const perItemFields = document.getElementById('perItemFields');
    const capacityField = document.getElementById('capacity');
    const capacityFieldGroup = document.getElementById('capacityField');
    const quantityNightFieldInput = document.getElementById('quantity_night');
    const quantityItemFieldInput = document.getElementById('quantity_item');
    const createAddonBtn = document.getElementById('createAddonBtn');

    const hiddenQuantityUnit = document.getElementById('hidden_quantity_unit');
    const hiddenQuantityFlat = document.getElementById('hidden_quantity_flat');
    const hiddenQuantityNight = document.getElementById('hidden_quantity_night');
    const hiddenQuantityItem = document.getElementById('hidden_quantity_item');

    const commonRequiredFields = ['name', 'base_price', 'price_type', 'billing_cycle'];

    const priceTypeRequirements = {
        'per_unit': ['capacity'],
        'per_item': ['quantity_item'],
        'per_night': [],
        'flat_rate': []
    };

    function hideAllConditional() {
        perUnitFields.classList.remove('visible');
        flatRateFields.classList.remove('visible');
        perNightFields.classList.remove('visible');
        perItemFields.classList.remove('visible');
    }

    function toggleConditionalFields() {
        hideAllConditional();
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

        updateHiddenQuantityFields();
        handleCapacityVisibility();
        updateCreateButtonState();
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

    function updateHiddenQuantityFields() {
        switch (priceTypeSelect.value) {
            case 'per_unit':
                hiddenQuantityUnit.disabled = false;
                hiddenQuantityFlat.disabled = true;
                hiddenQuantityNight.disabled = true;
                hiddenQuantityItem.disabled = true;
                break;
            case 'flat_rate':
                hiddenQuantityUnit.disabled = true;
                hiddenQuantityFlat.disabled = false;
                hiddenQuantityNight.disabled = true;
                hiddenQuantityItem.disabled = true;
                hiddenQuantityFlat.value = '';
                break;
            case 'per_night':
                hiddenQuantityUnit.disabled = true;
                hiddenQuantityFlat.disabled = true;
                hiddenQuantityNight.disabled = false;
                hiddenQuantityItem.disabled = true;
                const nightValue = quantityNightFieldInput.value || '1';
                hiddenQuantityNight.value = nightValue;
                break;
            case 'per_item':
                hiddenQuantityUnit.disabled = true;
                hiddenQuantityFlat.disabled = true;
                hiddenQuantityNight.disabled = true;
                hiddenQuantityItem.disabled = false;
                const itemValue = quantityItemFieldInput.value || '1';
                hiddenQuantityItem.value = itemValue;
                break;
        }
    }

    function updateCreateButtonState() {
        const currentPriceType = priceTypeSelect.value;
        if (!currentPriceType) {
            createAddonBtn.disabled = true;
            return;
        }

        const requiredFields = [...commonRequiredFields, ...priceTypeRequirements[currentPriceType]];
        let allFieldsValid = true;

        requiredFields.forEach(fieldId => {
            const field = document.getElementById(fieldId);
            if (field && !field.disabled && field.offsetParent !== null) {
                if (!field.value || String(field.value).trim() === '') {
                    allFieldsValid = false;
                }
            }
        });

        createAddonBtn.disabled = !allFieldsValid;
    }

    function setupFieldListeners() {
        const allFields = document.querySelectorAll(
            '#addonForm input, #addonForm select, #addonForm textarea');
        allFields.forEach(field => {
            field.addEventListener('input', function() {
                updateHiddenQuantityFields();
                updateCreateButtonState();
            });
            field.addEventListener('change', function() {
                updateHiddenQuantityFields();
                updateCreateButtonState();
            });
        });

        if (quantityNightFieldInput) {
            quantityNightFieldInput.addEventListener('input', updateHiddenQuantityFields);
        }
        if (quantityItemFieldInput) {
            quantityItemFieldInput.addEventListener('input', updateHiddenQuantityFields);
        }

        billingCycleField.addEventListener('change', function() {
            handleCapacityVisibility();
            updateCreateButtonState();
        });
    }

    toggleConditionalFields();
    setupFieldListeners();

    priceTypeSelect.addEventListener('change', toggleConditionalFields);

    document.getElementById('addonForm').addEventListener('submit', function(e) {
        const currentPriceType = priceTypeSelect.value;
        const requiredFields = [...commonRequiredFields, ...priceTypeRequirements[
            currentPriceType]];
        let isValid = true;

        requiredFields.forEach(fieldId => {
            const field = document.getElementById(fieldId);
            if (field && !field.disabled && field.offsetParent !== null) {
                const hasValue = field.value && String(field.value).trim() !== '';
                if (!hasValue) {
                    isValid = false;
                    field.style.borderColor = '#dc2626';
                    if (!field.nextElementSibling || !field.nextElementSibling.classList
                        .contains('error-message')) {
                        const errorMsg = document.createElement('span');
                        errorMsg.className = 'error-message';
                        errorMsg.textContent = 'This field is required';
                        field.parentNode.appendChild(errorMsg);
                    }
                } else {
                    field.style.borderColor = '#cbd5e1';
                    if (field.nextElementSibling && field.nextElementSibling.classList
                        .contains('error-message')) {
                        field.nextElementSibling.remove();
                    }
                }
            }
        });

        if (!isValid) {
            e.preventDefault();
            const firstError = this.querySelector('.error-message');
            if (firstError) firstError.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
        }
    });
});
