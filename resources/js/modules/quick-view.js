import { notify } from '@/components/notify';
import { initCountdowns } from '@/components/countdown';
import { initProductForm } from '@/modules/product-form';

/** Opens a product from a list in a dialog. */
export function initQuickView() {
    const dialog = document.querySelector('#quickView');

    if (!dialog) return;

    const body = dialog.querySelector('.modal-body');

    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-quick-view]');

        if (!button) return;

        const modal = window.bootstrap.Modal.getOrCreateInstance(dialog);

        body.innerHTML = '<div class="skeleton skeleton--tall"></div>';
        modal.show();

        try {
            const { data } = await window.axios.get(button.dataset.quickView);

            body.innerHTML = data;
            initCountdowns(body);
            initProductForm(body.querySelector('[data-product-form]'), () => modal.hide());
        } catch {
            modal.hide();
            notify('The product could not be opened. Please try again.', 'error');
        }
    });
}
