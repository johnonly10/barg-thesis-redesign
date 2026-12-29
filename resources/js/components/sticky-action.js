/** Bar at the bottom of small screens, shown while the real order or reserve button is out of view. */
export function initStickyAction() {
    const bar = document.querySelector('[data-sticky-action]');
    const target = bar && document.querySelector(bar.dataset.stickyAction);

    if (!target) return;

    new IntersectionObserver(([entry]) => {
        bar.hidden = entry.isIntersecting;
        document.body.classList.toggle('has-sticky-action', !entry.isIntersecting);
    }).observe(target);

    bar.querySelector('button')?.addEventListener('click', () => {
        target.querySelector('[type="submit"]').click();
    });
}
