import { notify } from '@/components/notify';
import { addToCart, openCart } from '@/modules/cart';

const amount = (value) => Number(value).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** Options, quantity and order buttons of one product. `onAdded` runs before the cart panel opens. */
export function initProductForm(box, onAdded = () => {}) {
    const form = box.querySelector('form');
    const { quantity } = form.elements;
    const limits = JSON.parse(box.dataset.limits);
    const variants = [...form.querySelectorAll('[data-variant]')];
    const buttons = form.querySelectorAll('[data-add], [data-buy-now]');
    const find = (name) => box.querySelector(`[data-${name}]`);
    let available = Number(box.dataset.quantity);

    /* Price and stock ----------------------------------------------------- */
    function showPrice({ regular, price }) {
        const saving = regular - price;

        find('price').textContent = `₱${amount(price)}`;
        find('regular').textContent = `₱${amount(regular)}`;
        find('saving-amount').textContent = amount(saving);
        find('saving-percent').textContent = regular > 0 ? Math.round((saving / regular) * 100) : 0;
        find('before').hidden = saving <= 0;
        find('saving').hidden = saving <= 0;
    }

    function showStock(count) {
        const stock = find('stock');
        const soldOut = count <= limits.outOfStock;
        const low = count <= Math.max(limits.reorder, 5);

        available = count;
        stock.className = `buy-box__stock ${soldOut ? 'is-out' : low ? 'is-low' : 'is-in'}`;
        stock.textContent = soldOut ? 'Out of stock' : low ? `Only ${count} left` : `In stock (${count})`;
        buttons.forEach((button) => { button.disabled = soldOut; });
        quantity.max = Math.max(1, count);
        setQuantity(quantity.value, false);
    }

    function setQuantity(value, warn = true) {
        const wanted = Math.max(1, Number.parseInt(value, 10) || 1);
        const max = Math.max(1, available);

        if (wanted > max && warn) notify(`Only ${available} items are available for this product.`, 'warning');

        quantity.value = Math.min(wanted, max);
    }

    form.addEventListener('click', ({ target }) => {
        if (target.dataset.step) setQuantity(Number(quantity.value) + Number(target.dataset.step));
    });
    quantity.addEventListener('change', () => setQuantity(quantity.value));

    /* Variants ------------------------------------------------------------ */
    variants.forEach((button) => button.addEventListener('click', () => {
        const variant = JSON.parse(button.dataset.variant);
        const note = find('variant-description');

        variants.forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
        form.elements.variant_id.value = variant.id;
        find('variant-error').hidden = true;
        note.textContent = variant.description;
        note.hidden = !variant.description;
        showPrice(variant);
        showStock(variant.quantity);
    }));

    /* Order --------------------------------------------------------------- */
    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const buyNow = event.submitter?.matches('[data-buy-now]');
        const pressed = event.submitter ?? buttons[0];

        if (variants.length && !form.elements.variant_id.value) {
            find('variant-error').hidden = false;
            find('variant-error').scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        buttons.forEach((button) => { button.disabled = true; });
        pressed.classList.add('is-loading');

        try {
            if (await addToCart(form.action, new FormData(form), box.dataset.loginUrl)) {
                if (buyNow) {
                    window.location.href = box.dataset.checkoutUrl;
                    return;
                }

                onAdded();
                openCart();
            }
        } catch (error) {
            notify(error.message, 'error');
        }

        pressed.classList.remove('is-loading');
        buttons.forEach((button) => { button.disabled = available <= limits.outOfStock; });
    });

    showStock(available);
}
