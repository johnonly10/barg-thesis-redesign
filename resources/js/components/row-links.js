const INTERACTIVE = 'a, button, input, select, textarea, label, form, .dropdown-menu';

/** Rows and cards with a data-href open that page when clicked, or with Enter when focused. */
export function initRowLinks() {
    const open = (event) => {
        const row = event.target.closest('[data-href]');

        if (row && !event.target.closest(INTERACTIVE)) {
            window.location.href = row.dataset.href;
        }
    };

    document.addEventListener('click', open);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target.matches('[data-href]')) open(event);
    });
}
