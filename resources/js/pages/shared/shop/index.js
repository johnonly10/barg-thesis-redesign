import { notify } from '@/components/notify';
import { debounce } from '@/utils/debounce';
import { escapeHtml } from '@/utils/html';

const shop = document.querySelector('#shop');
const form = document.querySelector('#shopFilters');
const list = document.querySelector('#product-list');
const pages = document.querySelector('#pagination-container');
const count = document.querySelector('#shopCount');
const active = document.querySelector('#shopActive');
const filterCount = document.querySelector('#shopFilterCount');
const groups = [...form.querySelectorAll('[data-category-group]')];
const { search, priceRange } = form.elements;
const onlyBoxes = [...form.querySelectorAll('[data-only]')];
let latest = 0;

const parentOf = (group) => group.querySelector('[data-category="parent"]');
const childrenOf = (group) => [...group.querySelectorAll('[data-category="child"]')];
const labelOf = (box) => box.closest('label').querySelector('span').textContent;

/* State of the filters ---------------------------------------------------- */
function setGroup(group, checked) {
    [parentOf(group), ...childrenOf(group)].forEach((box) => { box.checked = checked; });
}

/** A category is ticked when everything in it is, and half ticked when only a part is. */
function syncGroups() {
    groups.forEach((group) => {
        const parent = parentOf(group);
        const children = childrenOf(group);
        const some = children.some((child) => child.checked);

        if (children.length) parent.checked = children.every((child) => child.checked);
        parent.indeterminate = some && !parent.checked;
    });
}

function showActive() {
    const tags = groups.flatMap((group) => (parentOf(group).checked ? [parentOf(group)] : childrenOf(group).filter((box) => box.checked)))
        .map((box) => ({ key: `category:${box.value}`, label: labelOf(box) }));

    if (priceRange.value) {
        tags.push({ key: 'price', label: labelOf([...priceRange].find((radio) => radio.checked)) });
    }

    onlyBoxes.filter((box) => box.checked).forEach((box) => tags.push({ key: `only:${box.value}`, label: labelOf(box) }));

    filterCount.textContent = tags.length;
    filterCount.hidden = !tags.length;

    if (search.value.trim()) tags.unshift({ key: 'search', label: `“${search.value.trim()}”` });

    active.hidden = !tags.length;
    active.innerHTML = tags.map(({ key, label }) => `
        <span class="filter-tag">${escapeHtml(label)}
            <button type="button" data-remove="${escapeHtml(key)}" aria-label="Remove filter ${escapeHtml(label)}">
                <i class="fa-regular fa-xmark" aria-hidden="true"></i>
            </button>
        </span>`).join('') + '<button type="button" class="shop__clear" data-remove="all">Clear all</button>';

    const whole = groups.filter((group) => parentOf(group).checked);
    const any = groups.some((group) => parentOf(group).checked || parentOf(group).indeterminate);

    shop.querySelectorAll('[data-chip]').forEach((chip) => {
        const isActive = chip.dataset.chip
            ? whole.some((group) => group.dataset.categoryGroup === chip.dataset.chip)
            : !any;

        chip.classList.toggle('is-active', isActive);
        if (isActive) chip.setAttribute('aria-current', 'true');
        else chip.removeAttribute('aria-current');
    });
}

function removeFilter(key) {
    const [type, id] = key.split(':');

    if (type === 'all' || type === 'search') search.value = '';
    if (type === 'all' || type === 'price') [...priceRange].forEach((radio) => { radio.checked = radio.value === ''; });
    if (type === 'all') groups.forEach((group) => setGroup(group, false));
    if (type === 'all' || type === 'only') {
        onlyBoxes.filter((box) => type === 'all' || box.value === id).forEach((box) => { box.checked = false; });
    }

    if (type === 'category') {
        const box = form.querySelector(`[data-category][value="${id}"]`);

        if (box.dataset.category === 'parent') setGroup(box.closest('[data-category-group]'), false);
        else box.checked = false;
    }
}

/* Products ---------------------------------------------------------------- */
async function load(page = 1) {
    const request = ++latest;
    const params = Object.fromEntries(new FormData(form));

    delete params['only[]'];
    onlyBoxes.filter((box) => box.checked).forEach((box, index) => { params[`only[${index}]`] = box.value; });

    params.page = page;
    params.search = search.value.trim();
    params.categories = [...form.querySelectorAll('[data-category]:checked')].map((box) => box.value).join(',');
    form.elements.page.value = page;
    list.setAttribute('aria-busy', 'true');
    syncGroups();
    showActive();

    try {
        const { data } = await window.axios.get(form.action, { params });

        // Ignore the answer to an older choice.
        if (request !== latest) return;

        list.innerHTML = data.products;
        pages.innerHTML = data.pagination;

        const total = Number(list.querySelector('[data-total]').dataset.total);
        count.textContent = `${total} ${total === 1 ? 'product' : 'products'}`;

        // The address keeps the choice, so that it survives a reload and can be shared.
        const defaults = { page: '1', order: '-1' };
        const query = new URLSearchParams(Object.entries(params).filter(([key, value]) => value !== '' && String(value) !== defaults[key]));
        window.history.replaceState(null, '', query.size ? `${form.action}?${query}` : form.action);
    } catch {
        notify('Error loading products.', 'error');
    } finally {
        if (request === latest) list.removeAttribute('aria-busy');
    }
}

const loadSoon = debounce(() => load(), 300);

/* Events ------------------------------------------------------------------ */
shop.addEventListener('change', ({ target }) => {
    if (target.form !== form || target === search) return;
    if (target.dataset.category === 'parent') setGroup(target.closest('[data-category-group]'), target.checked);

    syncGroups();
    showActive();
    loadSoon();
});

search.addEventListener('input', loadSoon);

form.addEventListener('submit', (event) => {
    event.preventDefault();
    load();
});

shop.addEventListener('click', async (event) => {
    const chip = event.target.closest('[data-chip]');
    const remove = event.target.closest('[data-remove]');
    const link = event.target.closest('#pagination-container a.page-link');

    if (chip) {
        event.preventDefault();
        groups.forEach((group) => setGroup(group, group.dataset.categoryGroup === chip.dataset.chip));
        load();
    } else if (remove) {
        removeFilter(remove.dataset.remove);
        load();
    } else if (link) {
        event.preventDefault();
        await load(new URL(link.href).searchParams.get('page') ?? 1);
        shop.querySelector('.shop__toolbar').scrollIntoView({ behavior: 'smooth' });
    }
});

// A link can name a whole category without the categories in it.
const partial = groups.filter((group) => parentOf(group).checked && childrenOf(group).some((child) => !child.checked));

partial.forEach((group) => setGroup(group, true));
syncGroups();

if (partial.length) load();
else showActive();
