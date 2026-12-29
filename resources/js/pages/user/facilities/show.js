import { initGalleries } from '@/components/gallery';

initGalleries();

/** The note below a price list tells that the chosen price is a discount that needs a proof. */
document.querySelectorAll('#client_type, #whole_client_type, #price_id, #whole_price_id').forEach((select) => {
    const note = select.closest('.section-content').querySelector('#discount-note');

    if (!note) return;

    const update = () => {
        note.style.display = select.selectedOptions[0]?.dataset.discount === '1' ? 'block' : 'none';
    };

    select.addEventListener('change', update);
    update();
});
