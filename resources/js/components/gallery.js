/** With a mouse, the picture is enlarged under the pointer. */
function zoomOnHover(frame) {
    if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;

    frame.addEventListener('mousemove', (event) => {
        const { left, top, width, height } = frame.getBoundingClientRect();

        frame.style.setProperty('--x', `${((event.clientX - left) / width) * 100}%`);
        frame.style.setProperty('--y', `${((event.clientY - top) / height) * 100}%`);
        frame.classList.add('is-zoomed');
    });
    frame.addEventListener('mouseleave', () => frame.classList.remove('is-zoomed'));
}

/** Thumbnails, arrows and full-screen view of <x-gallery>. */
export function initGalleries() {
    document.querySelectorAll('[data-gallery]').forEach((gallery) => {
        const thumbs = [...gallery.querySelectorAll('[data-index]')];
        let current = 0;

        zoomOnHover(gallery.querySelector('.gallery__open'));

        if (thumbs.length < 2) return;

        function show(index) {
            current = (index + thumbs.length) % thumbs.length;

            gallery.querySelector('[data-gallery-image]').src = thumbs[current].querySelector('img').src;
            gallery.querySelector('[data-gallery-original]').src = thumbs[current].dataset.original;
            gallery.querySelector('[data-gallery-counter]').textContent = `${current + 1} of ${thumbs.length}`;
            thumbs.forEach((thumb, i) => thumb.setAttribute('aria-current', String(i === current)));

            // Scroll only the row of thumbnails, never the page.
            const row = thumbs[current].parentElement;
            row.scrollTo({ left: thumbs[current].offsetLeft - row.offsetLeft - row.clientWidth / 2 + 38, behavior: 'smooth' });
        }

        gallery.addEventListener('click', (event) => {
            const button = event.target.closest('[data-index], [data-step]');

            if (button) show(button.dataset.step ? current + Number(button.dataset.step) : Number(button.dataset.index));
        });

        gallery.addEventListener('keydown', (event) => {
            const step = { ArrowLeft: -1, ArrowRight: 1 }[event.key];

            if (step) {
                event.preventDefault();
                show(current + step);
            }
        });
    });
}
