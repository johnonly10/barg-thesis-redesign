import { notify } from '@/components/notify';

/** Heart buttons on cards and product pages. The heart only changes after the server saved it. */
export function initWishlist() {
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-wishlist]');

        if (!button || button.disabled) return;

        button.disabled = true;

        try {
            const { data } = await window.axios.post(button.dataset.wishlist);

            document.querySelectorAll(`[data-wishlist="${button.dataset.wishlist}"]`).forEach((heart) => {
                heart.setAttribute('aria-pressed', String(data.saved));
                heart.querySelector('i').className = `${data.saved ? 'fa-solid' : 'fa-regular'} fa-heart`;
            });
            notify(data.saved ? `${button.dataset.name} was saved to your wishlist.` : `${button.dataset.name} was removed from your wishlist.`, 'success');
        } catch (error) {
            if (error.response?.status === 401) window.location.href = button.dataset.loginUrl;
            else notify('Your wishlist could not be changed. Please try again.', 'error');
        } finally {
            button.disabled = false;
        }
    });
}
