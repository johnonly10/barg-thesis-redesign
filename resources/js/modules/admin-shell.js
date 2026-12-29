const COLLAPSED = 'sidebar-collapsed';
const OPEN = 'sidebar-open';
const STORAGE_KEY = 'admin.sidebar';
const SECTIONS_KEY = 'admin.sidebar.closed';

/** Sections the user closed. The section of the current page always stays open. */
function initSections(sidebar) {
    const headings = [...sidebar.querySelectorAll('[data-sidebar-section]')];
    const closed = new Set(JSON.parse(localStorage.getItem(SECTIONS_KEY) || '[]'));
    const set = (heading, open) => {
        heading.setAttribute('aria-expanded', String(open));
        heading.nextElementSibling.hidden = !open;
    };

    headings.forEach((heading) => {
        const name = heading.dataset.sidebarSection;

        if (closed.has(name) && !heading.nextElementSibling.querySelector('.is-active')) set(heading, false);

        heading.addEventListener('click', () => {
            const open = heading.getAttribute('aria-expanded') !== 'true';

            set(heading, open);
            closed[open ? 'delete' : 'add'](name);
            localStorage.setItem(SECTIONS_KEY, JSON.stringify([...closed]));
        });
    });
}

/** Sidebar of the admin layout: groups, collapsed state on desktop and drawer on small screens. */
export function initAdminShell() {
    const root = document.documentElement;
    const sidebar = document.querySelector('.sidebar');
    const toggle = document.querySelector('#sidebarToggle');
    const isSmall = window.matchMedia('(max-width: 1024px)');

    if (!sidebar) return;

    function setDrawer(open) {
        root.classList.toggle(OPEN, open);
        toggle.setAttribute('aria-expanded', String(open));
        (open ? sidebar.querySelector('a, button') : toggle).focus();
    }

    toggle.addEventListener('click', () => {
        if (isSmall.matches) {
            setDrawer(!root.classList.contains(OPEN));
            return;
        }

        const collapsed = root.classList.toggle(COLLAPSED);
        toggle.setAttribute('aria-expanded', String(!collapsed));
        localStorage.setItem(STORAGE_KEY, collapsed ? 'collapsed' : 'open');
    });

    document.querySelector('.sidebar-backdrop').addEventListener('click', () => setDrawer(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && root.classList.contains(OPEN)) setDrawer(false);
    });
    isSmall.addEventListener('change', () => root.classList.remove(OPEN));

    sidebar.addEventListener('click', (event) => {
        const group = event.target.closest('[data-sidebar-group]');

        if (!group) return;

        const open = group.getAttribute('aria-expanded') !== 'true';

        group.setAttribute('aria-expanded', String(open));
        group.nextElementSibling.hidden = !open;
    });

    initSections(sidebar);
    sidebar.querySelector('.is-active')?.scrollIntoView({ block: 'nearest' });
}
