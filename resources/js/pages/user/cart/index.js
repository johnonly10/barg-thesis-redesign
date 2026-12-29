import { setCartCount } from '@/modules/cart';

const confirmRemoval = (title, text, confirmButtonText) => Swal.fire({
    title,
    text,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText,
    customClass: { confirmButton: 'swal2-danger' },
}).then(({ isConfirmed }) => isConfirmed);

const showError = (text) => Swal.fire({ title: 'Error', text, icon: 'error', confirmButtonText: 'OK' });

/** Ask before a form is sent. `form.submit()` does not raise the submit event again. */
function askBefore(selector, question) {
    document.querySelectorAll(selector).forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (await confirmRemoval(...question(form))) form.submit();
        });
    });
}

askBefore('.remove-item-form', (form) => [
    'Remove Item',
    `Are you sure you want to remove "${form.dataset.itemName}" from your cart?`,
    'Yes, remove it!',
]);

askBefore('#clear-cart-form', () => [
    'Clear Cart',
    'Are you sure you want to remove all items from your cart?',
    'Yes, clear cart!',
]);

// Another variant is saved only after "Confirm"; "Cancel" resets the form.
document.querySelectorAll('.variant-form').forEach((form) => {
    const actions = form.querySelector('.variant-actions');

    form.addEventListener('change', () => { actions.hidden = false; });
    form.addEventListener('reset', () => { actions.hidden = true; });
});

async function updateQuantity(rowId, action) {
    const row = document.getElementById(`cart-item-${rowId}`);
    const quantity = row.querySelector('.qty-control__number');
    const name = row.querySelector('.js-item-name').textContent.trim();

    if (action === 'decrease' && quantity.value === '1') {
        const text = `This will remove "${name}" from your cart. Are you sure?`;

        if (!await confirmRemoval('Remove Item', text, 'Yes, remove it!')) return;
    }

    try {
        const { data } = await window.axios.put(`/cart/qty/${action}/${rowId}`);

        if (!data.success) {
            showError(data.error || 'An error occurred while updating the cart.');
            return;
        }

        if (data.newQty === 0 || data.removed) {
            row.remove();

            if (!document.querySelector('.cart-table tbody tr')) window.location.reload();
        } else {
            quantity.value = data.newQty;
            row.querySelector('.item-total').textContent = `₱${data.itemTotal}`;
        }

        document.getElementById('cartTotals').innerHTML = data.summary;
        setCartCount([...document.querySelectorAll('.qty-control__number')].reduce((sum, { value }) => sum + Number(value), 0));
    } catch (error) {
        console.error(error);
        showError(error.response?.data?.error || 'An error occurred while updating the cart.');
    }
}

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-cart-action]');

    if (button) updateQuantity(button.dataset.rowId, button.dataset.cartAction);
});
