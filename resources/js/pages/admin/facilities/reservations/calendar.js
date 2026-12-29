import { page } from '@/utils/page-data';
import { escapeHtml } from '@/utils/html';
import { notify } from '@/components/notify';

const MAX_ENTRIES = 3;
const TONES = { pending: 'warning', reserved: 'primary', completed: 'success', canceled: 'danger' };
const DAY_LABELS = { full: 'Full', partly: 'Places left', free: 'Free' };

const root = document.getElementById('calendar');
const grid = document.getElementById('calendar-grid');
const facility = document.getElementById('calendar-facility');
const status = document.getElementById('calendar-status');
const conflictBox = document.getElementById('calendar-conflicts');
const modal = new window.bootstrap.Modal('#dayModal');

const pad = (number) => String(number).padStart(2, '0');
const key = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
const parse = (text) => new Date(`${text}T00:00:00`);
const longDate = (text) => parse(text).toLocaleDateString('en-PH', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });

let month = new Date(new Date().getFullYear(), new Date().getMonth(), 1);
let data = { reservations: [], conflicts: [], days: {} };
let request;

const on = (day) => data.reservations.filter(({ ranges }) => ranges.some(([from, to]) => from <= day && day <= to));
const conflictsOn = (day) => data.conflicts.filter(({ date }) => date === day);
const stateOf = (day) => (facility.value ? data.days[day] ?? 'free' : null);

function dayCell(date) {
    const day = key(date);
    const entries = on(day);
    const clashing = new Set(conflictsOn(day).flatMap(({ payments }) => payments));
    const state = stateOf(day);
    const classes = ['calendar__day', date.getMonth() !== month.getMonth() && 'is-outside', day === key(new Date()) && 'is-today'].filter(Boolean);
    const label = `${longDate(day)}, ${entries.length} reservation${entries.length === 1 ? '' : 's'}${state ? `, ${DAY_LABELS[state]}` : ''}${clashing.size ? ', overlapping bookings' : ''}`;

    return `
        <button type="button" class="${classes.join(' ')}" data-day="${day}" aria-label="${escapeHtml(label)}">
            <span class="calendar__number"><b>${date.getDate()}</b>${state ? `<span class="calendar__dot is-${state}" title="${DAY_LABELS[state]}"></span>` : ''}</span>
            ${entries.slice(0, MAX_ENTRIES).map(({ id, status: tone, facility: place, customer }) => `
                <span class="calendar__entry is-${tone} ${clashing.has(id) ? 'has-conflict' : ''}">${escapeHtml(facility.value ? customer : place)}</span>`).join('')}
            ${entries.length > MAX_ENTRIES ? `<span class="calendar__more">+${entries.length - MAX_ENTRIES} more</span>` : ''}
        </button>`;
}

function draw() {
    const cells = [];

    for (let date = parse(data.from); key(date) <= data.to; date.setDate(date.getDate() + 1)) cells.push(dayCell(date));

    grid.innerHTML = cells.join('');
    document.querySelectorAll('[data-day-legend]').forEach((item) => { item.hidden = !facility.value; });

    conflictBox.hidden = !data.conflicts.length;
    conflictBox.innerHTML = data.conflicts.length
        ? `<strong>${data.conflicts.length} overlapping booking${data.conflicts.length === 1 ? '' : 's'}:</strong> ${data.conflicts.slice(0, 4)
            .map(({ facility: place, room, date }) => `${escapeHtml(place)}${room ? ` (${escapeHtml(room)})` : ''} on ${longDate(date)}`).join('; ')}${data.conflicts.length > 4 ? ' and more' : ''}. Choose the day to see them.`
        : '';
}

async function load() {
    request?.abort();
    const current = new AbortController();
    request = current;
    document.getElementById('calendar-title').textContent = month.toLocaleDateString('en-PH', { month: 'long', year: 'numeric' });
    root.setAttribute('aria-busy', 'true');

    const query = new URLSearchParams({ year: month.getFullYear(), month: month.getMonth() + 1 });
    if (facility.value) query.set('facility', facility.value);
    if (status.value) query.set('status', status.value);

    try {
        const response = await fetch(`${page.calendarUrl}?${query}`, { headers: { Accept: 'application/json' }, signal: current.signal });

        if (!response.ok) throw new Error(`Calendar answered ${response.status}`);
        data = await response.json();
        draw();
    } catch (error) {
        if (error.name === 'AbortError') return;
        notify('The calendar could not be loaded. Please try again.', 'error');
    }

    if (request === current) root.setAttribute('aria-busy', 'false');
}

function showDay(day) {
    const entries = on(day);
    const state = stateOf(day);
    const fact = (label, value) => (value ? `<div><dt>${label}</dt><dd>${escapeHtml(value)}</dd></div>` : '');

    document.getElementById('dayModalTitle').textContent = longDate(day);
    document.getElementById('dayModalBody').innerHTML = `
        ${conflictsOn(day).map(({ facility: place, room, reason }) => `<div class="alert alert-danger">${escapeHtml(place)}${room ? ` (${escapeHtml(room)})` : ''}: ${escapeHtml(reason)}</div>`).join('')}
        ${state ? `<p class="note-text">${{ full: 'The facility is full on this day.', partly: 'There are places left on this day.', free: 'The facility is free on this day.' }[state]}</p>` : ''}
        ${entries.map((entry) => `
            <article class="day-entry">
                <div class="day-entry__head"><strong>${escapeHtml(entry.customer)}</strong><span class="badge bg-${TONES[entry.status]}">${escapeHtml(entry.status_label)}</span></div>
                <dl class="facts">
                    ${fact('Facility', entry.room ? `${entry.facility}, ${entry.room}` : entry.facility)}
                    ${fact('Stay', entry.stay)}
                    ${fact('Time', entry.time)}
                    ${fact('Email', entry.email)}
                    ${fact('Phone', entry.phone)}
                    ${fact('Payment', `${entry.amount}, ${entry.payment.toLowerCase()}`)}
                </dl>
                <a class="btn btn-sm btn-outline-primary" href="${escapeHtml(entry.url)}">Open reservation #${entry.id}</a>
            </article>`).join('') || '<p class="note-text">There is no reservation on this day.</p>'}`;
    modal.show();
}

root.addEventListener('click', (event) => {
    const step = event.target.closest('[data-step]');
    const day = event.target.closest('[data-day]');

    if (step) {
        month = new Date(month.getFullYear(), month.getMonth() + Number(step.dataset.step), 1);
        load();
    } else if (event.target.closest('[data-today]')) {
        month = new Date(new Date().getFullYear(), new Date().getMonth(), 1);
        load();
    } else if (day) {
        showDay(day.dataset.day);
    }
});
[facility, status].forEach((select) => select.addEventListener('change', load));

load();
