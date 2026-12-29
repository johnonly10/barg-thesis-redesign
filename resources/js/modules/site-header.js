/** Blocks with a dark background. */
const DARK = '.hero, .page-banner, .home-facilities, .category-card, .promo, .site-footer';

/** Navigation bar of the public site: menu on small screens, look while scrolling, and the "back to top" button. */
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

    const bar = header.querySelector('.site-header__bar');

    /** Whether the part of the page behind the bar is dark, which decides the colour of the links. */
    function updateTone() {
        const { top, height } = bar.getBoundingClientRect();
        const middle = top + height / 2;

        header.dataset.tone = [...document.querySelectorAll(DARK)].some((block) => {
            const box = block.getBoundingClientRect();

            return box.top <= middle && box.bottom >= middle;
        }) ? 'dark' : 'light';
    }

    function onScroll() {
        updateTone();
        header.classList.toggle('is-scrolled', window.scrollY > 16);
        goTop.hidden = window.scrollY < 400;
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', updateTone);
    goTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    onScroll();
}
