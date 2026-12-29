import { notify } from '@/components/notify';

const KEY = 'compare-facilities';
const bar = document.querySelector('#compareBar');
const boxes = [...document.querySelectorAll('[data-compare]')];
const limit = Number(bar.dataset.limit);
let chosen = JSON.parse(sessionStorage.getItem(KEY) ?? '[]');

function show() {
    sessionStorage.setItem(KEY, JSON.stringify(chosen));
    boxes.forEach((box) => { box.checked = chosen.includes(box.dataset.compare); });
    bar.hidden = !chosen.length;
    bar.querySelector('span').textContent = chosen.length < 2 ? 'Choose one more facility to compare' : `${chosen.length} facilities chosen`;

    const link = bar.querySelector('a');
    link.href = `${bar.dataset.url}?ids=${chosen.join(',')}`;
    link.classList.toggle('disabled', chosen.length < 2);
}

boxes.forEach((box) => box.addEventListener('change', () => {
    const id = box.dataset.compare;

    if (box.checked && chosen.length >= limit) notify(`You can compare up to ${limit} facilities.`, 'warning');
    else chosen = box.checked ? [...chosen, id] : chosen.filter((other) => other !== id);

    show();
}));

bar.querySelector('[data-compare-clear]').addEventListener('click', () => {
    chosen = [];
    show();
});

show();
