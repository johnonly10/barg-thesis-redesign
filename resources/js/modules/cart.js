import { notify } from '@/components/notify';

const badges = () => document.querySelectorAll('[data-cart-count]');
const token = () => document.querySelector('meta[name="csrf-token"]').content;

/** Number of items on the cart button of the navigation bar. */
export function setCartCount(count) {
    badges().forEach((badge) => {
        badge.textContent = count;
        badge.hidden = !count;
        badge.classList.remove('is-bumped');
        // Reading the width restarts the animation.
        void badge.offsetWidth;
        badge.classList.add('is-bumped');
    });
}

/**
 * Send a product to the cart. Resolves with true once it is added; when the server answers with a page
 * (sign-in needed, or a message about the stock) the visitor is taken there.
 */
export async function addToCart(url, fields, loginUrl) {
    const body = fields instanceof FormData ? fields : new URLSearchParams(fields);
    const response = await fetch(url, {
        method: 'POST',
        body,
        headers: { 'X-CSRF-TOKEN': token() },
        redirect: 'manual',
    });

    if (response.type === 'opaqueredirect') {
        window.location.reload();
        return false;
    }

    if (response.status === 401) {
        window.location.href = loginUrl;
        return false;
    }

    if (!response.ok) {
        const message = response.status === 403 ? (await response.json()).message : null;
        throw new Error(message ?? 'There was an issue adding the product to your cart.');
    }

    setCartCount(Number(badges()[0]?.textContent ?? 0) + Number(body.get('quantity')));

    return true;
}

/* Cart panel -------------------------------------------------------------- */
const drawer = () => document.querySelector('#cartDrawer');

async function loadDrawer() {
    const body = drawer().querySelector('.offcanvas-body');

    if (!body.childElementCount) body.innerHTML = '<div class="skeleton"></div>'.repeat(3);

    try {
        const { data } = await window.axios.get(drawer().dataset.url);

        body.innerHTML = data.html;
        setCartCount(data.count);
    } catch {
        body.innerHTML = '<p class="error-message" role="alert">The cart could not be loaded. Please try again.</p>';
    }
}

export function openCart() {
    window.bootstrap.Offcanvas.getOrCreateInstance(drawer()).show();

    return loadDrawer();
}

function initDrawer() {
    if (!drawer()) return;

    // The cart page itself already shows everything.
    document.querySelector('[data-cart-link]').addEventListener('click', (event) => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || window.location.pathname === event.currentTarget.pathname) return;

        event.preventDefault();
        openCart();
    });

    drawer().addEventListener('click', async (event) => {
        const button = event.target.closest('[data-drawer-step]');

        if (!button || drawer().querySelector('.is-loading')) return;

        button.classList.add('is-loading');

        try {
            const { data } = await window.axios.put(`/cart/qty/${button.dataset.drawerStep}/${button.dataset.rowId}`);

            if (data.error) notify(data.error, 'warning');
        } catch {
            notify('The quantity could not be changed. Please try again.', 'error');
        }

        await loadDrawer();
    });
}

/* Product cards ----------------------------------------------------------- */
/** "Add to Cart" buttons on product cards; products with variants open the quick view instead. */
function initQuickAdd() {
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-add-to-cart]');

        if (!button || button.classList.contains('is-loading')) return;

        const { addToCart: id, url, loginUrl, name } = button.dataset;

        button.classList.add('is-loading');

        try {
            if (await addToCart(url, { id, quantity: 1 }, loginUrl)) {
                notify(`${name} was added to your cart.`, 'success');
                button.classList.add('is-added');
                setTimeout(() => button.classList.remove('is-added'), 1800);
            }
        } catch (error) {
            notify(error.message, 'error');
        } finally {
            button.classList.remove('is-loading');
        }
    });
}

export function initCart() {
    initDrawer();
    initQuickAdd();
}
