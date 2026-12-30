/** Navigation bar of the public site: menu on small screens, line below it while scrolling, and the "back to top" button. */
export function initSiteHeader() {
    const header = document.querySelector('#siteHeader');
    const menu = document.querySelector('#navMenu');
    const toggle = document.querySelector('#navToggle');
    const goTop = document.querySelector('#goTop');

    if (!header) return;

    function setMenu(open) {
        header.classList.toggle('is-menu-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Close menu' : 'Menu');
    }

    const isOpen = () => header.classList.contains('is-menu-open');

    toggle.addEventListener('click', () => setMenu(!isOpen()));

    document.addEventListener('click', (event) => {
        if (isOpen() && !menu.contains(event.target) && !toggle.contains(event.target)) setMenu(false);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen()) {
            setMenu(false);
            toggle.focus();
        }
    });

    function onScroll() {
        header.classList.toggle('is-scrolled', window.scrollY > 4);
        goTop.hidden = window.scrollY < 400;
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    goTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    onScroll();
}
