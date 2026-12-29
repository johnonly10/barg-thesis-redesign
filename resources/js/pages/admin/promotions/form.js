const form = document.querySelector('#promotionForm');
const { kind } = form.elements;

/** Fields of another kind of promotion are hidden and not sent. */
function showFields() {
    form.querySelectorAll('[data-for]').forEach((part) => {
        const applies = part.dataset.for.split(' ').includes(kind.value);

        part.hidden = !applies;
        if (part.matches('fieldset')) part.disabled = !applies;
    });
    form.elements.code.required = kind.value === 'coupon';
}

kind.addEventListener('change', showFields);
showFields();

document.querySelector('#productSearch').addEventListener('input', ({ target }) => {
    const term = target.value.trim().toLowerCase();

    form.querySelectorAll('.promotion-form__products label').forEach((label) => {
        label.hidden = !label.textContent.toLowerCase().includes(term);
    });
});
