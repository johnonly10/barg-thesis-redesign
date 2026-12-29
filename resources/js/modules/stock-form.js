import { page } from '@/utils/page-data';

const LABELS = { stock_in: 'Pieces to add', stock_out: 'Pieces to remove', adjustment: 'Counted pieces' };

/** Dialog that changes the stock of a product. It shows the new quantity before anything is saved. */
export function initStockForm() {
    const root = document.querySelector('[data-stock-form]');

    if (!root) return;

    const form = root.querySelector('form');
    const product = form.elements.namedItem('product');
    const variant = form.elements.namedItem('variant_id');
    const quantity = form.elements.namedItem('quantity');
    const variantField = root.querySelector('[data-stock-variant]');
    const result = root.querySelector('[data-stock-result]');
    const chosen = () => (product ? page.stock[product.value] : Object.values(page.stock)[0]);
    const type = () => form.querySelector('[name="type"]:checked').value;

    function showResult() {
        const item = chosen();
        const isAdjustment = type() === 'adjustment';

        root.querySelector('[data-stock-label]').textContent = LABELS[type()];
        quantity.min = isAdjustment ? 0 : 1;
        quantity.setCustomValidity('');

        const now = item?.variants.length ? item.variants.find(({ id }) => String(id) === variant.value)?.stock : item?.stock;

        if (now === undefined) {
            result.textContent = '';
            return;
        }

        const amount = quantity.value === '' ? null : Number(quantity.value);
        const after = { stock_in: now + amount, stock_out: now - amount, adjustment: amount }[type()];

        if (amount !== null && after < 0) quantity.setCustomValidity(`Only ${now} in stock.`);
        result.textContent = amount === null ? `In stock now: ${now}` : `In stock now: ${now}. After saving: ${Math.max(after, 0)}${after < 0 ? ' (not possible)' : ''}`;
    }

    function showVariants(selected = '') {
        const variants = chosen()?.variants ?? [];

        variantField.hidden = !variants.length;
        variant.required = variants.length > 0;
        variant.disabled = !variants.length;
        variant.replaceChildren(new Option('Choose a variant', ''), ...variants.map(({ id, name, stock }) => new Option(`${name} (${stock} in stock)`, id)));
        variant.value = variants.some(({ id }) => String(id) === String(selected)) ? selected : '';
        if (chosen()) form.action = chosen().url;
        showResult();
    }

    product?.addEventListener('change', () => showVariants());
    variant.addEventListener('change', showResult);
    form.addEventListener('input', showResult);

    // A button can open the dialog for one variant or one kind of change.
    root.addEventListener('show.bs.modal', ({ relatedTarget }) => {
        if (!relatedTarget) return;
        if (relatedTarget.dataset.stockType) form.querySelector(`[value="${relatedTarget.dataset.stockType}"]`).checked = true;
        showVariants(relatedTarget.dataset.stockVariant);
    });

    showVariants(root.dataset.oldVariant);
    if (root.dataset.open === 'true') window.bootstrap.Modal.getOrCreateInstance(root).show();
}
