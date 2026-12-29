import { page } from '@/utils/page-data';
import { confirmAction, confirmForm } from '@/components/confirm-form';
import { initListPage } from '@/modules/list-page';

const bar = document.getElementById('bulk-bar');
const form = document.getElementById('bulk-form');
const checked = () => [...document.querySelectorAll('[data-check]:checked')].map((box) => box.value);

function showSelection() {
    const boxes = document.querySelectorAll('[data-check]');
    const count = checked().length;
    const all = document.querySelector('[data-check-all]');

    bar.hidden = !count;
    bar.querySelector('strong').textContent = `${count} selected`;

    if (all) {
        all.checked = count > 0 && count === boxes.length;
        all.indeterminate = count > 0 && count < boxes.length;
    }
}

const list = initListPage({
    url: page.adminProductsUrl,
    name: 'products',
    noun: 'product',
    search: '#product-search',
    params: { archived: page.requestArchived },
    filters: { category: 'Category', stock_status: 'Stock', featured: 'Featured', price_min: 'Price from', price_max: 'Price to', sort_by: 'Sort' },
    onUpdate: showSelection,
});

confirmForm('.archive', { action: 'archive', noun: 'product' });

document.addEventListener('change', (event) => {
    if (event.target.matches('[data-check-all]')) {
        document.querySelectorAll('[data-check]').forEach((box) => { box.checked = event.target.checked; });
    }
    if (event.target.matches('[data-check-all], [data-check]')) showSelection();
});

document.addEventListener('click', async (event) => {
    const sort = event.target.closest('[data-sort]');
    const bulk = event.target.closest('[data-bulk]');
    const download = event.target.closest('[data-export]');

    if (sort) {
        document.getElementById('sort_by').value = sort.dataset.sort;
        list.applyFilters();
    } else if (download) {
        // The selected products, or everything that matches the filters.
        const query = new URLSearchParams(window.location.search);
        query.delete('page');
        checked().forEach((id) => query.append('ids[]', id));
        window.location.href = `${page.exportUrl}?${query}`;
    } else if (bulk) {
        const ids = checked();
        const note = `${ids.length} product${ids.length === 1 ? '' : 's'} will be hidden from the shop. They can be restored later.`;

        if (bulk.dataset.bulk === 'archive' && !(await confirmAction({ action: 'archive', noun: 'selection', note }))) return;

        form.elements.action.value = bulk.dataset.bulk;
        form.querySelectorAll('[name="ids[]"]').forEach((input) => input.remove());
        ids.forEach((id) => form.append(Object.assign(document.createElement('input'), { type: 'hidden', name: 'ids[]', value: id })));
        form.requestSubmit();
    }
});
