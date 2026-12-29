import { page } from '@/utils/page-data';

window.__HAS_ADDONS__ = page.hasAnyAddons;

document.addEventListener('DOMContentLoaded', function() {
    if (!window.__HAS_ADDONS__) return;
    window.addonCalendars = {};
    window.addonSelectedDates = {};
    window.addonUnavailableDates = page.unavailableDates;
    window.perItemQuantityData = page.perItemQuantityData;
    window.perContractRemainingCapacity = page.perContractRemainingCapacity;
    initializeAddonsScript();
    observeFacilityDates();
});

function observeFacilityDates() {
    const dateFromInputs = document.querySelectorAll('input[name="date_from"],#date_from');
    const dateToInputs = document.querySelectorAll('input[name="date_to"],#date_to');
    [...dateFromInputs, ...dateToInputs].forEach(input => {
        if (input) {
            input.addEventListener('change', () => {
                setTimeout(() => {
                    initializeAllCalendars();
                    updateAddonControls();
                }, 100)
            });
        }
    });
    const confirmBtn = document.getElementById('confirm-dates');
    if (confirmBtn) {
        confirmBtn.addEventListener('click', () => {
            setTimeout(() => {
                initializeAllCalendars();
                updateAddonControls();
            }, 300)
        });
    }
}

function getFacilityDates() {
    let facilityStart = '',
        facilityEnd = '';
    const hiddenDateFrom = document.querySelector('input[name="date_from"]');
    const hiddenDateTo = document.querySelector('input[name="date_to"]');
    if (hiddenDateFrom && hiddenDateFrom.value) {
        facilityStart = hiddenDateFrom.value;
    }
    if (hiddenDateTo && hiddenDateTo.value) {
        facilityEnd = hiddenDateTo.value;
    }
    if (!facilityStart || !facilityEnd) {
        const startDateDisplay = document.getElementById('start-date-display');
        const endDateDisplay = document.getElementById('end-date-display');
        if (startDateDisplay && startDateDisplay.textContent && endDateDisplay && endDateDisplay.textContent) {
            facilityStart = formatDateFromDisplay(startDateDisplay.textContent);
            facilityEnd = formatDateFromDisplay(endDateDisplay.textContent);
        }
    }
    return {
        facilityStart,
        facilityEnd
    };
}

function formatDateFromDisplay(dateString) {
    if (!dateString || dateString === 'Not selected') return '';
    try {
        const d = new Date(dateString);
        if (isNaN(d.getTime())) return '';
        return d.toISOString().split('T')[0];
    } catch (e) {
        return '';
    }
}

function waitForFullCalendar(cb, maxAttempts = 50) {
    let a = 0;
    const i = setInterval(() => {
        a++;
        if (typeof FullCalendar !== 'undefined' && typeof FullCalendar.Calendar !== 'undefined') {
            clearInterval(i);
            cb();
        } else if (a >= maxAttempts) {
            clearInterval(i);
        }
    }, 100);
}

function initializeAllCalendars() {
    waitForFullCalendar(() => {
        const allAddons = [...page.perUnitAddons, ...page.perNightAddons, ...
            page.perItemAddons, ...page.flatRateAddons
        ];
        const unavailableDates = window.addonUnavailableDates || {};
        const perItemQuantityData = window.perItemQuantityData || {};
        const addonsData = page.filteredAddons;
        const {
            facilityStart,
            facilityEnd
        } = getFacilityDates();
        allAddons.forEach(addonId => {
            const calendarEl = document.getElementById(`addon_calendar-${addonId}`);
            if (!calendarEl) return;
            if (!facilityStart || !facilityEnd) {
                calendarEl.innerHTML =
                    '<div class="alert alert-warning">Please select facility dates first</div>';
                return;
            }
            if (window.addonCalendars[addonId]) {
                window.addonCalendars[addonId].destroy();
            }
            calendarEl.innerHTML = '';
            const addon = addonsData[addonId];
            const isPerItem = addon && addon.price_type === 'per_item';
            let unavailableEvents = [],
                quantityEvents = [];
            const addonUnavailable = unavailableDates[addonId] || [];
            addonUnavailable.forEach(dt => {
                const unavailStart = new Date(dt.date_from);
                const unavailEnd = new Date(dt.date_to);
                const facilityStartDate = new Date(facilityStart);
                const facilityEndDate = new Date(facilityEnd);
                if (unavailStart <= facilityEndDate && unavailEnd >= facilityStartDate) {
                    const adjustedStart = unavailStart < facilityStartDate ?
                        facilityStartDate : unavailStart;
                    const adjustedEnd = unavailEnd > facilityEndDate ? facilityEndDate :
                        unavailEnd;
                    unavailableEvents.push({
                        start: adjustedStart.toISOString().split('T')[0],
                        end: new Date(adjustedEnd.getTime() + 86400000)
                            .toISOString().split('T')[0],
                        backgroundColor: '#dc3545',
                        borderColor: '#dc3545',
                        display: 'background'
                    });
                }
            });
            if (isPerItem && addon.billing_cycle === 'per_day') {
                const reservationData = perItemQuantityData[addonId] || [];
                reservationData.forEach(r => {
                    const resStart = new Date(r.date_from);
                    const resEnd = new Date(r.date_to);
                    const facilityStartDate = new Date(facilityStart);
                    const facilityEndDate = new Date(facilityEnd);
                    if (resStart <= facilityEndDate && resEnd >= facilityStartDate) {
                        if (r.remaining_quantity === 0) {
                            getDatesBetween(
                                resStart < facilityStartDate ? facilityStart : r
                                .date_from,
                                resEnd > facilityEndDate ? facilityEnd : r.date_to
                            ).forEach(d => {
                                quantityEvents.push({
                                    title: "unavailable",
                                    start: d,
                                    color: '#dc3545',
                                    textColor: '#ffffff',
                                    classNames: ['small-text-event',
                                        'rounded-event', 'centered-text'
                                    ],
                                    display: 'auto'
                                });
                            });
                        } else {
                            getDatesBetween(
                                resStart < facilityStartDate ? facilityStart : r
                                .date_from,
                                resEnd > facilityEndDate ? facilityEnd : r.date_to
                            ).forEach(d => {
                                quantityEvents.push({
                                    title: `${r.remaining_quantity} available`,
                                    start: d,
                                    color: '#28a745',
                                    textColor: '#ffffff',
                                    classNames: ['small-text-event',
                                        'rounded-event', 'centered-text'
                                    ],
                                    display: 'auto'
                                });
                            });
                        }
                    }
                });
                getDatesBetween(facilityStart, facilityEnd).forEach(d => {
                    const hasReservation = reservationData.some(res => {
                        const resStart = new Date(res.date_from);
                        const resEnd = new Date(res.date_to);
                        const currentDate = new Date(d);
                        return currentDate >= resStart && currentDate <= resEnd;
                    });
                    if (!hasReservation) {
                        const defaultQty = addon.quantity || 0;
                        if (defaultQty > 0) {
                            quantityEvents.push({
                                title: `${defaultQty} available`,
                                start: d,
                                color: '#28a745',
                                textColor: '#ffffff',
                                classNames: ['small-text-event', 'rounded-event',
                                    'centered-text'
                                ],
                                display: 'auto'
                            });
                        } else {
                            quantityEvents.push({
                                title: "unavailable",
                                start: d,
                                color: '#dc3545',
                                textColor: '#ffffff',
                                classNames: ['small-text-event', 'rounded-event',
                                    'centered-text'
                                ],
                                display: 'auto'
                            });
                        }
                    }
                });
            }
            if (!window.addonSelectedDates[addonId]) {
                window.addonSelectedDates[addonId] = {
                    dateFrom: '',
                    dateTo: '',
                    selectedDates: []
                };
            }
            let selectedState = window.addonSelectedDates[addonId];
            let clickCount = 0;
            const selectedEvents = selectedState.selectedDates.filter(date => {
                const dateObj = new Date(date);
                const facilityStartObj = new Date(facilityStart);
                const facilityEndObj = new Date(facilityEnd);
                return dateObj >= facilityStartObj && dateObj <= facilityEndObj;
            }).map(d => ({
                start: d,
                backgroundColor: '#28a745',
                borderColor: '#28a745',
                display: 'background'
            }));
            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                initialDate: facilityStart,
                height: 'auto',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: ''
                },
                validRange: {
                    start: facilityStart,
                    end: new Date(new Date(facilityEnd).getTime() + 86400000).toISOString()
                        .split('T')[0]
                },
                events: isPerItem ? [...quantityEvents, ...selectedEvents] : [...
                    unavailableEvents, ...quantityEvents, ...selectedEvents
                ],
                datesSet: function() {
                    setTimeout(() => {
                        calendar.updateSize();
                    }, 50);
                },
                dateClick: function(info) {
                    const clickedDate = info.dateStr,
                        clickedDateObj = new Date(clickedDate),
                        facilityStartObj = new Date(facilityStart),
                        facilityEndObj = new Date(facilityEnd);
                    if (clickedDateObj < facilityStartObj || clickedDateObj >
                        facilityEndObj) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Date Outside Range',
                            text: 'Please select dates within your facility booking period.',
                            confirmButtonColor: '#3085d6'
                        });
                        return;
                    }
                    const isUnavailable = unavailableEvents.some(ev => {
                        const eventStart = new Date(ev.start),
                            eventEnd = new Date(ev.end);
                        return clickedDateObj >= eventStart && clickedDateObj <
                            eventEnd;
                    });
                    if (isUnavailable) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Date Not Available',
                            text: 'The selected date is not available for this addon.',
                            confirmButtonColor: '#3085d6'
                        });
                        return;
                    }
                    if (isPerItem && addon.billing_cycle === 'per_day') {
                        const aq = getAvailableQuantityForDate(addonId, clickedDate,
                            addon.quantity || 0);
                        if (aq === 0) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Date Not Available',
                                text: 'No items available for the selected date.',
                                confirmButtonColor: '#3085d6'
                            });
                            return;
                        }
                    }
                    clickCount++;
                    if (clickCount === 1) {
                        selectedState.dateFrom = clickedDate;
                        selectedState.dateTo = '';
                        selectedState.selectedDates = [clickedDate];
                    } else if (clickCount === 2) {
                        selectedState.dateTo = clickedDate;
                        const fd = new Date(selectedState.dateFrom),
                            td = new Date(selectedState.dateTo);
                        if (fd > td) {
                            const tmp = selectedState.dateFrom;
                            selectedState.dateFrom = selectedState.dateTo;
                            selectedState.dateTo = tmp;
                        }
                        selectedState.selectedDates = getDatesBetween(selectedState
                            .dateFrom, selectedState.dateTo);
                        const ok = selectedState.selectedDates.every(d => {
                            const dateObj = new Date(d);
                            if (dateObj < facilityStartObj || dateObj >
                                facilityEndObj) return false;
                            if (unavailableEvents.some(ev => {
                                    const eventStart = new Date(ev.start),
                                        eventEnd = new Date(ev.end);
                                    return dateObj >= eventStart &&
                                        dateObj < eventEnd;
                                })) return false;
                            if (isPerItem && addon.billing_cycle ===
                                'per_day') {
                                return getAvailableQuantityForDate(addonId, d,
                                    addon.quantity || 0) > 0;
                            }
                            return true;
                        });
                        if (!ok) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Date Range Not Available',
                                text: 'Some selected dates are not available.',
                                confirmButtonColor: '#3085d6'
                            });
                            selectedState.dateFrom = '';
                            selectedState.dateTo = '';
                            selectedState.selectedDates = [];
                            clickCount = 0;
                        } else {
                            clickCount = 0;
                        }
                    }
                    if (clickCount > 2) {
                        clickCount = 1;
                        selectedState.dateFrom = clickedDate;
                        selectedState.dateTo = '';
                        selectedState.selectedDates = [clickedDate];
                    }
                    window.addonSelectedDates[addonId] = selectedState;
                    updateSelectedDatesDisplay(addonId, selectedState);
                    if (isPerItem && addon.billing_cycle === 'per_day') {
                        updatePerItemInputs(addonId, selectedState.selectedDates
                            .length > 0);
                    }
                    const upd = selectedState.selectedDates.map(d => ({
                        start: d,
                        backgroundColor: '#28a745',
                        borderColor: '#28a745',
                        display: 'background'
                    }));
                    calendar.removeAllEvents();
                    calendar.addEventSource(isPerItem ? [...quantityEvents, ...upd] : [
                        ...unavailableEvents, ...quantityEvents, ...upd
                    ]);
                    updateNightsInput(addonId, selectedState.selectedDates.length);
                }
            });
            calendar.render();
            window.addonCalendars[addonId] = calendar;
            setTimeout(() => {
                calendar.updateSize();
            }, 300);
            updateSelectedDatesDisplay(addonId, selectedState);
            updateNightsInput(addonId, selectedState.selectedDates.length);
            if (isPerItem && addon.billing_cycle === 'per_day') {
                updatePerItemInputs(addonId, selectedState.selectedDates.length > 0);
            }
        });
    });
}

function getAvailableQuantityForDate(addonId, date, defQ) {
    const data = window.perItemQuantityData[addonId] || [];
    let avail = defQ;
    data.forEach(r => {
        const rs = new Date(r.date_from),
            re = new Date(r.date_to),
            cd = new Date(date);
        if (cd >= rs && cd <= re) {
            if (r.remaining_quantity < avail) {
                avail = r.remaining_quantity;
            }
        }
    });
    return avail;
}

function getDatesBetween(s, e) {
    const out = [];
    const st = new Date(s),
        en = new Date(e),
        cur = new Date(st);
    while (cur <= en) {
        out.push(cur.toISOString().split('T')[0]);
        cur.setDate(cur.getDate() + 1);
    }
    return out;
}

function updateSelectedDatesDisplay(addonId, state) {
    const disp = document.querySelector(`#selected_dates_display-${addonId} .selected-dates-text`);
    const days = document.querySelector(`#selected_dates_display-${addonId} .days-count-text`);
    const df = document.getElementById(`addon_date_from-${addonId}`);
    const dt = document.getElementById(`addon_date_to-${addonId}`);
    const sd = document.getElementById(`addon_selected_dates-${addonId}`);
    if (!disp || !days) return;
    const count = state.selectedDates.length;
    if (state.dateFrom && !state.dateTo) {
        state.dateTo = state.dateFrom;
    }
    if (state.dateFrom && state.dateTo) {
        disp.textContent = `${state.dateFrom} to ${state.dateTo}`;
        days.textContent = `${count} days`;
        if (df) df.value = state.dateFrom;
        if (dt) dt.value = state.dateTo;
        if (sd) sd.value = JSON.stringify(state.selectedDates);
    } else if (state.dateFrom) {
        disp.textContent = `${state.dateFrom} (select end date)`;
        days.textContent = '1 day';
        if (df) df.value = state.dateFrom;
        if (dt) dt.value = state.dateFrom;
        if (sd) sd.value = JSON.stringify([state.dateFrom]);
    } else {
        disp.textContent = 'None';
        days.textContent = '0 days';
        if (df) df.value = '';
        if (dt) dt.value = '';
        if (sd) sd.value = '';
    }
    updateNightsInput(addonId, count);
}

function updateNightsInput(addonId, count) {
    const input = document.querySelector(`input[name="addon_nights[${addonId}]"]`);
    if (input) input.value = count;
}

function updatePerItemInputs(addonId, hasDates) {
    const q = document.querySelector(`input[name="addon_quantity[${addonId}]"].per-item-quantity`);
    const c = document.querySelector(`input[name="addon_checkbox[${addonId}]"][data-billing-cycle="per_day"]`);
    if (q) {
        q.disabled = !hasDates;
        if (!hasDates) q.value = 0;
    }
    if (c) {
        c.disabled = !hasDates;
        if (!hasDates) c.checked = false;
    }
}

function lockPerContractControlsByCapacity(addonId) {
    const data = page.filteredAddons;
    const addon = data[addonId];
    if (!addon || addon.billing_cycle !== 'per_contract') return;
    if (addon.price_type === 'flat_rate') return;
    const rem = (window.perContractRemainingCapacity && window.perContractRemainingCapacity[addonId] != null) ?
        parseInt(window.perContractRemainingCapacity[addonId]) : null;
    const cb = document.querySelector(`input[name="addon_checkbox[${addonId}]"]`);
    const q = document.querySelector(`input[name="addon_quantity[${addonId}]"]`);
    const out = rem === 0;
    if (cb) {
        cb.disabled = out || cb.disabled;
        if (out) cb.checked = false;
        cb.title = out ? 'No remaining capacity' : '';
    }
    if (q) {
        q.disabled = out || q.disabled;
        if (out) q.value = 0;
        q.title = out ? 'No remaining capacity' : '';
    }
}

function lockPerItemPerContractByQuantity(addonId) {
    const data = page.filteredAddons;
    const addon = data[addonId];
    if (!addon) return;
    if (addon.price_type !== 'per_item' || addon.billing_cycle !== 'per_contract') return;
    const qty = parseInt(addon.quantity ?? 0);
    const cb = document.querySelector(`input[name="addon_checkbox[${addonId}]"]`);
    const q = document.querySelector(`input[name="addon_quantity[${addonId}]"]`);
    if (cb && !addon.is_based_on_quantity) {
        if (qty > 0) {
            cb.disabled = false;
            cb.removeAttribute('disabled');
            cb.title = '';
        } else {
            cb.disabled = true;
            cb.checked = false;
            cb.title = 'No items available';
        }
    }
    if (q && addon.is_based_on_quantity) {
        if (qty > 0) {
            q.disabled = false;
            q.removeAttribute('disabled');
            q.max = qty;
            if ((parseInt(q.value) || 0) > qty) {
                q.value = qty;
            }
            q.title = '';
        } else {
            q.disabled = true;
            q.value = 0;
            q.title = 'No items available';
        }
    }
}

function updateAddonControls() {
    const {
        facilityStart,
        facilityEnd
    } = getFacilityDates();
    const ok = facilityStart && facilityEnd;
    document.querySelectorAll('.addon-checkbox').forEach(cb => {
        const pd = (cb.getAttribute('data-billing-cycle') === 'per_day');
        if (pd) {
            cb.disabled = !ok;
            if (!ok) cb.checked = false;
        }
    });
    document.querySelectorAll('.addon-quantity').forEach(i => {
        const pd = (i.getAttribute('data-billing-cycle') === 'per_day');
        if (pd) {
            i.disabled = !ok;
            if (!ok) i.value = 0;
        }
    });
    document.querySelectorAll('.nights-input').forEach(i => {
        const pn = (i.getAttribute('data-price-type') === 'per_night');
        if (pn) {
            i.disabled = !ok;
            if (!ok) i.value = 1;
        }
    });
    const data = page.filteredAddons;
    Object.keys(data).forEach(id => {
        lockPerContractControlsByCapacity(id);
        lockPerItemPerContractByQuantity(id);
    });
}

function validatePerItemQuantity(input, addonId) {
    const data = page.filteredAddons;
    const addon = data[addonId];
    if (!addon || addon.price_type !== 'per_item') return true;
    const val = parseInt(input.value) || 0;
    if (addon.billing_cycle === 'per_contract') {
        if (addon.quantity !== null && typeof addon.quantity !== 'undefined') {
            const lim = parseInt(addon.quantity);
            if (val > lim) {
                Swal.fire({
                    icon: 'error',
                    title: 'Quantity Limit Exceeded',
                    text: `Only ${lim} items available. You entered ${val}.`,
                    confirmButtonColor: '#3085d6'
                }).then(() => {
                    input.value = lim;
                    input.focus();
                });
                return false;
            }
        }
        return true;
    }
    if (addon.billing_cycle !== 'per_day') return true;
    const st = window.addonSelectedDates[addonId];
    if (!st || st.selectedDates.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Select Dates First',
            text: 'Please select dates before entering quantity.',
            confirmButtonColor: '#3085d6'
        }).then(() => {
            input.value = 0;
            input.focus();
        });
        return false;
    }
    const dataQ = window.perItemQuantityData[addonId] || [];
    let minAvail = addon.quantity || 0;
    st.selectedDates.forEach(d => {
        let dateAvail = addon.quantity || 0;
        dataQ.forEach(r => {
            const rs = new Date(r.date_from),
                re = new Date(r.date_to),
                cd = new Date(d);
            if (cd >= rs && cd <= re) {
                if (r.remaining_quantity < dateAvail) {
                    dateAvail = r.remaining_quantity;
                }
            }
        });
        if (dateAvail < minAvail) {
            minAvail = dateAvail;
        }
    });
    if (val > minAvail) {
        Swal.fire({
            icon: 'error',
            title: 'Quantity Limit Exceeded',
            text: `Only ${minAvail} items available for the selected dates. You entered ${val}.`,
            confirmButtonColor: '#3085d6'
        }).then(() => {
            input.value = minAvail;
            input.focus();
        });
        return false;
    }
    return true;
}

function validatePerNightQuantity(input, addonId) {
    const data = page.filteredAddons;
    const addon = data[addonId];
    if (!addon || addon.price_type !== 'per_night') return true;
    if (addon.quantity === null || typeof addon.quantity === 'undefined') return true;
    const val = parseInt(input.value) || 0;
    const lim = parseInt(addon.quantity);
    if (val > lim) {
        Swal.fire({
            icon: 'error',
            title: 'Quantity Limit Exceeded',
            text: `Only ${lim} available. You entered ${val}.`,
            confirmButtonColor: '#3085d6'
        }).then(() => {
            input.value = lim;
            input.focus();
        });
        return false;
    }
    return true;
}

function validatePerUnitPerContractQuantity(input, addonId) {
    const data = page.filteredAddons;
    const addon = data[addonId];
    if (!addon) return true;
    if (addon.price_type !== 'per_unit') return true;
    if (addon.billing_cycle !== 'per_contract') return true;
    const val = parseInt(input.value) || 0;
    const hardCap = (addon.capacity != null) ? parseInt(addon.capacity) : null;
    const contractCap = (window.perContractRemainingCapacity && window.perContractRemainingCapacity[addonId] !=
        null) ? parseInt(window.perContractRemainingCapacity[addonId]) : null;
    const limits = [hardCap, contractCap].filter(v => v != null);
    const lim = limits.length ? Math.min(...limits) : null;
    if (lim != null && val > lim) {
        Swal.fire({
            icon: 'error',
            title: 'Quantity Limit Exceeded',
            text: `Only ${lim} units available for this add-on.`,
            confirmButtonColor: '#3085d6'
        }).then(() => {
            input.value = Math.max(0, lim);
            input.focus();
        });
        return false;
    }
    return true;
}

function calculatePerNightPrice(addonId, base, qty, nights) {
    const data = page.filteredAddons;
    const addon = data[addonId];
    if (!addon || addon.price_type !== 'per_night') return 0;
    let total = base * nights;
    if (addon.is_based_on_quantity && qty > 0) {
        total = total * qty;
    }
    return total;
}

function initializeAddonsScript() {
    let data;
    try {
        data = page.filteredAddons;
        if (!data || Object.keys(data).length === 0) {
            return;
        }
    } catch (e) {
        return;
    }
    let saved = {
        checkboxes: {},
        quantities: {},
        nights: {},
        dateFrom: {},
        dateTo: {}
    };
    window.savedAddonsState = saved;

    function validateCheckboxRequired(id) {
        const d = page.filteredAddons;
        const a = d[id];
        if (a && a.price_type === 'flat_rate' && a.billing_cycle === 'per_contract') return true;
        if (!a || a.billing_cycle !== 'per_contract') return true;
        const cb = document.querySelector(`input[name="addon_checkbox[${id}]"]`);
        const q = document.querySelector(`input[name="addon_quantity[${id}]"]`);
        if (cb && !a.is_based_on_quantity) return cb.checked;
        if (q && a.is_based_on_quantity) return (parseInt(q.value) > 0);
        return true;
    }

    function saveState() {
        const d = page.filteredAddons;
        document.querySelectorAll('.addon-checkbox').forEach(cb => {
            const id = cb.getAttribute('data-addon-id');
            const a = d[id];
            if (!cb.disabled && validateCheckboxRequired(id)) {
                saved.checkboxes[id] = cb.checked;
            } else {
                saved.checkboxes[id] = false;
            }
        });
        document.querySelectorAll('.addon-quantity').forEach(i => {
            const id = i.getAttribute('data-addon-id');
            const a = d[id];
            if (!i.disabled && validateCheckboxRequired(id)) {
                saved.quantities[id] = parseInt(i.value) || 0;
            } else {
                saved.quantities[id] = 0;
            }
        });
        document.querySelectorAll('.nights-input').forEach(i => {
            const id = i.getAttribute('data-addon-id');
            if (!i.disabled) {
                saved.nights[id] = parseInt(i.value) || 1;
            }
        });
        Object.keys(window.addonSelectedDates).forEach(id => {
            const st = window.addonSelectedDates[id];
            saved.dateFrom[id] = st.dateFrom;
            saved.dateTo[id] = st.dateTo;
        });
    }

    function renderSelection() {
        const box = document.getElementById('selected-addons-display');
        if (!box) return;
        let rows = [];
        for (let id in saved.checkboxes) {
            if (saved.checkboxes[id]) {
                const a = data[id];
                if (a) {
                    let total = parseFloat(a.base_price),
                        days = saved.nights[id] || 1,
                        df = saved.dateFrom[id] || '',
                        dt = saved.dateTo[id] || '';
                    if (a.price_type === 'per_night') {
                        total = calculatePerNightPrice(id, a.base_price, 0, days);
                    } else if (a.billing_cycle === 'per_day' && (['per_unit', 'flat_rate', 'per_item'].includes(a
                            .price_type))) {
                        total = total * days;
                    }
                    rows.push({
                        name: a.name,
                        price: total,
                        days,
                        df,
                        dt,
                        id,
                        pt: a.price_type,
                        bc: a.billing_cycle
                    });
                }
            }
        }
        for (let id in saved.quantities) {
            const q = saved.quantities[id];
            if (q > 0) {
                const a = data[id];
                if (a) {
                    let total = parseFloat(a.base_price),
                        days = saved.nights[id] || 1,
                        df = saved.dateFrom[id] || '',
                        dt = saved.dateTo[id] || '';
                    if (a.price_type === 'per_night') {
                        total = calculatePerNightPrice(id, a.base_price, q, days);
                    } else if (a.billing_cycle === 'per_day') {
                        total = total * q * days;
                    } else {
                        total = total * q;
                    }
                    rows.push({
                        name: a.name,
                        price: total,
                        quantity: q,
                        days,
                        df,
                        dt,
                        id,
                        pt: a.price_type,
                        bc: a.billing_cycle
                    });
                }
            }
        }
        const parent = box.parentNode;
        const existing = parent.querySelectorAll('.row');
        existing.forEach(r => {
            if (r.querySelector('.client-type')) {
                r.remove();
            }
        });
        if (rows.length > 0) {
            const row = document.createElement('div');
            row.className = 'row';
            rows.forEach(a => {
                const col = document.createElement('div');
                col.className = 'col-md-6';
                const el = document.createElement('div');
                el.className = 'client-type';
                el.style.cssText =
                    'margin-bottom:15px;padding:15px;min-height:100px;display:flex;flex-direction:column;justify-content:space-between;border-radius:8px;background:#f3f4f6;border:1px solid #e5e7eb;box-shadow:0 1px 3px rgba(0,0,0,0.08)';
                let qty = a.quantity ? `Qty: ${a.quantity}` : '&nbsp;';
                let days = a.days && a.bc === 'per_day' && a.pt !== 'per_item' ? `Days: ${a.days}` : '';
                let range = '';
                if (a.df && a.dt && a.bc === 'per_day') {
                    range =
                        `<div style="font-size:0.9em;color:#059669;margin-bottom:2px;">Dates: ${a.df} to ${a.dt}</div>`;
                } else if (a.df && a.bc === 'per_day') {
                    range =
                        `<div style="font-size:0.9em;color:#059669;margin-bottom:2px;">Date: ${a.df}</div>`;
                }
                el.innerHTML =
                    `<div style="font-weight:600;margin-bottom:4px;color:#111827;">Name: ${a.name}</div><div style="font-weight:500;margin-bottom:4px;color:#0066cc;">Price: ₱${a.price.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})}</div>${range}<div style="font-size:0.9em;color:#374151;margin-bottom:2px;">${qty}</div>${days?`<div style="font-size:0.9em;color:#374151;">${days}</div>`:''}`;
                col.appendChild(el);
                row.appendChild(col);
            });
            parent.insertBefore(row, box);
        }
    }
    const modal = document.getElementById('addonsModal');
    if (modal) {
        modal.addEventListener('show.bs.modal', () => {
            setTimeout(() => {
                initializeAllCalendars();
                updateAddonControls();
            }, 100);
        });
        modal.addEventListener('shown.bs.modal', () => {
            setTimeout(() => {
                Object.values(window.addonCalendars).forEach(c => {
                    if (c) {
                        c.updateSize();
                    }
                });
            }, 100);
        });
        const saveBtn = document.querySelector('#addonsModal .btn-primary[data-bs-dismiss="modal"]');
        if (saveBtn) {
            saveBtn.addEventListener('click', () => {
                saveState();
                renderSelection();
            });
        }
    }
    const acc = document.querySelectorAll('.accordion-collapse');
    acc.forEach(a => {
        a.addEventListener('shown.bs.collapse', function() {
            const id = this.id.replace('perUnitCollapse', '').replace('perNightCollapse', '')
                .replace('perItemCollapse', '').replace('flatRateCollapse', '');
            const c = window.addonCalendars[id];
            if (c) {
                setTimeout(() => {
                    c.updateSize();
                }, 150);
            }
        });
    });
    document.addEventListener('input', function(e) {
        if (e.target.classList.contains('addon-quantity')) {
            const id = e.target.getAttribute('data-addon-id');
            if (id) {
                setTimeout(() => validatePerItemQuantity(e.target, id), 100);
                setTimeout(() => validatePerUnitPerContractQuantity(e.target, id), 110);
            }
        }
        if (e.target.classList.contains('per-night-quantity')) {
            const id = e.target.getAttribute('data-addon-id');
            if (id) {
                setTimeout(() => validatePerNightQuantity(e.target, id), 50);
            }
        }
    });
    updateAddonControls();
}

document.addEventListener('DOMContentLoaded', function() {
    document.addEventListener('show.bs.modal', function(e) {
        const open = document.querySelector('.modal.show');
        if (open && open.contains(document.activeElement)) {
            document.activeElement.blur();
        }

        document.querySelectorAll('.modal').forEach(function(m) {
            if (m !== e.target) m.setAttribute('inert', '');
        });
    });

    document.addEventListener('hide.bs.modal', function(e) {
        if (e.target.contains(document.activeElement)) {
            document.activeElement.blur();
        }
    });

    document.addEventListener('hidden.bs.modal', function() {
        document.querySelectorAll('.modal[inert]').forEach(function(m) {
            m.removeAttribute('inert');
        });
    });
});
