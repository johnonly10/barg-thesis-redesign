/** Block a second submit of the same form while the first one is being sent. */
export function initSubmitOnce() {
    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (event.defaultPrevented || form.method !== 'post' || form.target === '_blank') return;

        if (form.dataset.sending) {
            event.preventDefault();
            return;
        }

        form.dataset.sending = 'true';
        form.querySelectorAll('button[type="submit"]').forEach((button) => button.classList.add('is-loading'));
    });

    // The browser can restore this page from its cache when the user goes back.
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form[data-sending]').forEach((form) => {
            delete form.dataset.sending;
            form.querySelectorAll('.is-loading').forEach((button) => button.classList.remove('is-loading'));
        });
    });
}
