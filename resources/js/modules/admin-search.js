import { debounce } from '@/utils/debounce';
import { escapeHtml } from '@/utils/html';

/** Search of the top bar: products, facilities, orders, reservations, users and pages. */
export function initAdminSearch() {
    const root = document.querySelector('[data-admin-search]');

    if (!root) return;

    const input = root.querySelector('input');
    const panel = root.querySelector('.admin-search__panel');
    const items = () => [...panel.querySelectorAll('.admin-search__item')];
    let request;

    const show = (html) => {
        panel.innerHTML = html;
        panel.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    };
    const hide = () => {
        panel.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
    };
    const message = (text) => show(`<p class="admin-search__message">${escapeHtml(text)}</p>`);

    function render(groups) {
        const names = Object.keys(groups);

        if (!names.length) return message('Nothing was found. Try a name, an email address or a number.');

        let number = 0;

        return show(names.map((name) => `
            <p class="admin-search__group">${escapeHtml(name)}</p>
            ${groups[name].map(({ label, text, url }) => `
                <a class="admin-search__item" role="option" id="admin-search-${number++}" href="${escapeHtml(url)}">
                    <span>${escapeHtml(label)}</span><small>${escapeHtml(text)}</small>
                </a>`).join('')}`).join(''));
    }

    const search = debounce(async () => {
        const term = input.value.trim();

        request?.abort();
        if (term.length < 2 && !/^\d$/.test(term)) return hide();

        request = new AbortController();
        message('Searching…');

        try {
            const response = await fetch(`${root.dataset.adminSearch}?q=${encodeURIComponent(term)}`, {
                headers: { Accept: 'application/json' },
                signal: request.signal,
            });

            if (!response.ok) throw new Error(`Search answered ${response.status}`);
            render((await response.json()).groups);
        } catch (error) {
            if (error.name !== 'AbortError') message('The search is not available right now. Please try again.');
        }

        return undefined;
    }, 250);

    function move(step) {
        const all = items();
        const next = all[(all.findIndex((item) => item.classList.contains('is-active')) + step + all.length) % all.length];

        all.forEach((item) => item.classList.toggle('is-active', item === next));
        next?.scrollIntoView({ block: 'nearest' });
        if (next) input.setAttribute('aria-activedescendant', next.id);
    }

    input.addEventListener('input', search);
    input.addEventListener('focus', () => { if (items().length) panel.hidden = false; });
    input.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const hasActive = items().some((item) => item.classList.contains('is-active'));
            move(event.key === 'ArrowDown' ? 1 : hasActive ? -1 : 0);
        } else if (event.key === 'Enter') {
            const target = panel.querySelector('.is-active') ?? items()[0];

            event.preventDefault();
            if (target && !panel.hidden) window.location.href = target.href;
        } else if (event.key === 'Escape') {
            hide();
        }
    });

    document.addEventListener('click', (event) => { if (!root.contains(event.target)) hide(); });
    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            input.focus();
            input.select();
        }
    });
}
