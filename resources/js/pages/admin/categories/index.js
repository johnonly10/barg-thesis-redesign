import { page } from '@/utils/page-data';
import { confirmForm } from '@/components/confirm-form';
import { initListPage } from '@/modules/list-page';

initListPage({
    url: page.adminCategoriesUrl,
    name: 'categories',
    noun: 'category',
    search: '#category-search',
});

confirmForm('.delete', { action: 'archive', noun: 'category' });

// A parent category opens and closes the list of its subcategories.
$(document).on('click', '.parent-row', function (event) {
    if (event.target.closest('a, button, form')) return;

    const $children = $(`.children-of-${this.dataset.categoryId}`);
    const open = !this.classList.contains('expanded');

    if (!$children.length) return;

    this.classList.toggle('expanded', open);
    $children.toggle(open).toggleClass('show', open);
});
