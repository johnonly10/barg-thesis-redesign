import { debounce } from '@/utils/debounce';
import { escapeHtml } from '@/utils/html';

const MIN_LENGTH = 3;

/** Search box that grows out of the search icon, with suggestions for products and facilities. */
export function initSiteSearch() {
    const form = document.querySelector('#siteSearch');

    if (!form) return;

    const header = document.querySelector('#siteHeader');
    const toggle = document.querySelector('#searchToggle');
    const input = form.querySelector('#siteSearchInput');
    const results = form.querySelector('#siteSearchResults');
    const { url, productUrl, facilityUrl, productImages, facilityImages, productFallback, facilityFallback } = form.dataset;
    let lastTerm = '';

    const productItem = (product) => item({
        link: productUrl.replace(':slug', encodeURIComponent(product.slug)),
        name: product.name,
        sources: [`${productImages}/${product.image}`, productFallback],
        note: product.price ? `₱${Number(product.price).toLocaleString('en-PH', { minimumFractionDigits: 2 })}` : '',
    });

    const facilityItem = (facility) => {
        const image = String(facility.image ?? '').replace(/^facilities\//, '');

        return item({
            link: facilityUrl.replace(':slug', encodeURIComponent(facility.slug || facility.id)),
            name: facility.name,
            sources: [`${facilityImages}/thumbnails/${image}`, `${facilityImages}/${image}`, facilityFallback],
        });
    };

    const section = (title, items) => (items.length ? `<li>${title}</li>${items.join('')}` : '');

    async function search() {
        const term = input.value.trim();

        lastTerm = term;

        if (term.length < MIN_LENGTH) {
            results.innerHTML = term ? `<li>Type at least ${MIN_LENGTH} characters</li>` : '';
            return;
        }

        results.innerHTML = '<li>Searching…</li>';

        try {
            const { data } = await window.axios.get(url, { params: { query: term } });

            // A slower answer to an earlier text must not replace a newer one.
            if (term !== lastTerm) return;

            const more = data.products.length
                ? `<li class="site-search__more"><a href="${escapeHtml(`${form.action}?search=${encodeURIComponent(term)}`)}">See all products for “${escapeHtml(term)}”</a></li>`
                : '';

            results.innerHTML = section('Products', data.products.map(productItem)) + more
                + section('Facilities', data.facilities.map(facilityItem))
                || '<li>No results found</li>';
        } catch {
            if (term === lastTerm) results.innerHTML = '<li>The search failed. Please try again.</li>';
        }
    }

    const isOpen = () => !form.inert;

    function setOpen(open) {
        form.inert = !open;
        header.classList.toggle('is-search-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Close search' : 'Search');
    }

    toggle.addEventListener('click', () => {
        setOpen(!isOpen());
        if (isOpen()) input.focus({ preventScroll: true });
    });
    input.addEventListener('input', debounce(search, 300));
    // Enter opens the shop with the matching products, or the facility when only a facility matches.
    form.addEventListener('submit', (event) => {
        const first = results.querySelector('a');

        if (first && !results.querySelector('.site-search__more')) {
            event.preventDefault();
            first.click();
        }
    });

    form.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setOpen(false);
            toggle.focus();
            return;
        }

        if (!['ArrowDown', 'ArrowUp'].includes(event.key)) return;

        event.preventDefault();

        const stops = [input, ...results.querySelectorAll('a')];
        const step = event.key === 'ArrowDown' ? 1 : -1;

        stops[(stops.indexOf(document.activeElement) + step + stops.length) % stops.length].focus();
    });

    // Pictures that are missing are replaced by the next possible one.
    results.addEventListener('error', ({ target }) => {
        const [next, ...rest] = JSON.parse(target.dataset.sources ?? '[]');

        target.dataset.sources = JSON.stringify(rest);
        if (next) target.src = next;
    }, true);

    document.addEventListener('click', (event) => {
        if (isOpen() && !event.target.closest('#siteSearch, #searchToggle')) setOpen(false);
    });
}

function item({ link, name, sources: [first, ...rest], note = '' }) {
    return `<li class="site-search__item"><a href="${escapeHtml(link)}">
        <img src="${escapeHtml(first)}" data-sources="${escapeHtml(JSON.stringify(rest))}" alt="">
        <span>${escapeHtml(name)}</span>${note ? `<strong class="amount">${note}</strong>` : ''}
    </a></li>`;
}
