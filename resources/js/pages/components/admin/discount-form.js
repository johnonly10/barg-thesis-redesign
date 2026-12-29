document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('discountForm');
    const submitBtn = document.getElementById('submitDiscountBtn');
    const nameField = document.getElementById('name');
    const percentField = document.getElementById('percent');

    function validateForm() {
        const hasName = nameField.value.trim() !== '';
        const hasPercent = percentField.value !== '' &&
            parseFloat(percentField.value) >= 0 &&
            parseFloat(percentField.value) <= 100;

        submitBtn.disabled = !(hasName && hasPercent);
    }

    nameField.addEventListener('input', validateForm);
    percentField.addEventListener('input', validateForm);
    // Initial validation
    validateForm();

    form.addEventListener('submit', function(e) {
        if (!nameField.value.trim() || !percentField.value) {
            e.preventDefault();
            alert('Please fill in all required fields');
        }
    });
});
