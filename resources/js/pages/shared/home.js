const form = document.querySelector('#reserveForm');
const place = document.querySelector('#reservePlace');
const frame = document.querySelector('#welcomePhoto');
const campus = frame.querySelector('img');

/** Fade the big photo to the chosen facility, or back to the campus. */
async function showPlace() {
    const { photo } = place.selectedOptions[0].dataset;
    const picture = photo ? Object.assign(new Image(), { src: photo, alt: place.value }) : campus.cloneNode();
    const chosen = place.value;

    try {
        await picture.decode();
    } catch {
        return; // The photo is missing: the one on the page stays.
    }

    if (place.value !== chosen) return;

    picture.classList.add('is-entering');
    frame.append(picture);
    picture.addEventListener('animationend', () => {
        picture.classList.remove('is-entering');
        while (frame.firstElementChild !== picture) frame.firstElementChild.remove();
    }, { once: true });
}

place.addEventListener('change', showPlace);
if (place.value) showPlace();

// One facility without another wish: its own page already shows the dates and prices.
form.addEventListener('submit', (event) => {
    const { url } = place.selectedOptions[0].dataset;
    const { type, guests, date } = form.elements;

    if (url && !type.value && !guests.value && !date.value) {
        event.preventDefault();
        window.location.href = url;
    }
});
