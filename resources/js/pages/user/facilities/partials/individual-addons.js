import { page } from '@/utils/page-data';

document.addEventListener('DOMContentLoaded', function() {
    window.addonCalendars = {};
    window.addonSelectedDates = {};
    window.addonUnavailableDates = page.unavailableDates;
    window.perItemQuantityData = page.perItemQuantityData;
    window.perContractRemainingCapacity = page.perContractRemainingCapacity;
    initializeAddonsScript();
    observeFacilityDates();
});

function observeFacilityDates() {
    const dateFromInputs = document.querySelectorAll('input[name="date_from"], #date_from');
    const dateToInputs = document.querySelectorAll('input[name="date_to"], #date_to');
    [...dateFromInputs, ...dateToInputs].forEach(input => {
        if (input) {
            input.addEventListener('change', function() {
                setTimeout(() => {
                    initializeAllCalendars();
                    updateAddonControls();
                }, 100);
            });
        }
    });
    const confirmBtn = document.getElementById('confirm-dates');
    if (confirmBtn) {
        confirmBtn.addEventListener('click', function() {
            setTimeout(() => {
                initializeAllCalendars();
                updateAddonControls();
            }, 300);
        });
    }
}

function getFacilityDates() {
    let facilityStart = '';
    let facilityEnd = '';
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
        const date = new Date(dateString);
        if (isNaN(date.getTime())) return '';
        return date.toISOString().split('T')[0];
    } catch (e) {
        return '';
    }
}

function waitForFullCalendar(callback, maxAttempts = 50) {
    let attempts = 0;
    const checkInterval = setInterval(() => {
        attempts++;
        if (typeof FullCalendar !== 'undefined' && typeof FullCalendar.Calendar !== 'undefined') {
            clearInterval(checkInterval);
            callback();
        } else if (attempts >= maxAttempts) {
            clearInterval(checkInterval);
        }
    }, 100);
}

function initializeAllCalendars() {
    waitForFullCalendar(() => {
        const allAddons = [
            ...page.perUnitAddons,
            ...page.perNightAddons,
            ...page.perItemAddons,
            ...page.flatRateAddons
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
            let unavailableEvents = [];
            let quantityEvents = [];
            if (isPerItem && addon.billing_cycle === 'per_day') {
                const reservationData = perItemQuantityData[addonId] || [];
                reservationData.forEach(reservation => {
                    if (reservation.remaining_quantity === 0) {
                        unavailableEvents.push({
                            start: reservation.date_from,
                            end: reservation.date_to,
                            color: '#dc3545',
                            title: 'unavailable',
                            classNames: ['small-text-event', 'rounded-event',
                                'centered-text'
                            ]
                        });
                    } else {
                        const datesInRange = getDatesBetween(reservation.date_from,
                            reservation.date_to);
                        datesInRange.forEach(date => {
                            quantityEvents.push({
                                title: `${reservation.remaining_quantity} available`,
                                start: date,
                                color: '#ffc107',
                                classNames: ['small-text-event',
                                    'rounded-event', 'centered-text'
                                ]
                            });
                        });
                    }
                });
                const allDatesInRange = getDatesBetween(facilityStart, facilityEnd);
                allDatesInRange.forEach(date => {
                    const hasReservation = reservationData.some(res => {
                        const resStart = new Date(res.date_from);
                        const resEnd = new Date(res.date_to);
                        const currentDate = new Date(date);
                        return currentDate >= resStart && currentDate <= resEnd;
                    });
                    if (!hasReservation) {
                        const defaultQuantity = addon.quantity || 0;
                        if (defaultQuantity > 0) {
                            quantityEvents.push({
                                title: `${defaultQuantity} available`,
                                start: date,
                                color: '#28a745',
                                classNames: ['small-text-event', 'rounded-event',
                                    'centered-text'
                                ]
                            });
                        }
                    }
                });
            } else {
                unavailableEvents = (unavailableDates[addonId] || []).map(date => ({
                    start: date.date_from,
                    end: date.date_to,
                    backgroundColor: '#dc3545',
                    borderColor: '#dc3545',
                    display: 'background'
                }));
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
            const selectedEvents = selectedState.selectedDates.map(date => ({
                start: date,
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
                events: [...unavailableEvents, ...quantityEvents, ...selectedEvents],
                datesSet: function() {
                    setTimeout(() => {
                        calendar.updateSize();
                    }, 50);
                },
                dateClick: function(info) {
                    const clickedDate = info.dateStr;
                    const clickedDateTime = new Date(clickedDate).getTime();
                    const startTime = new Date(facilityStart).getTime();
                    const endTime = new Date(facilityEnd).getTime();

                    if (clickedDateTime < startTime || clickedDateTime > endTime) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Date Outside Range',
                            text: 'Please select dates within your facility booking period.',
                            confirmButtonColor: '#3085d6'
                        });
                        return;
                    }

                    const isUnavailable = unavailableEvents.some(event => {
                        const eventStart = new Date(event.start);
                        const eventEnd = new Date(event.end);
                        const clicked = new Date(clickedDate);
                        return clicked >= eventStart && clicked <= eventEnd;
                    });

                    if (isUnavailable) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Date Not Available',
                            text: 'The selected dates are not available.',
                            confirmButtonColor: '#3085d6'
                        });
                        return;
                    }

                    if (isPerItem && addon.billing_cycle === 'per_day') {
                        const availableQuantity = getAvailableQuantityForDate(addonId,
                            clickedDate, addon.quantity || 0);
                        if (availableQuantity === 0) {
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
                        const fromDate = new Date(selectedState.dateFrom);
                        const toDate = new Date(selectedState.dateTo);
                        if (fromDate > toDate) {
                            const temp = selectedState.dateFrom;
                            selectedState.dateFrom = selectedState.dateTo;
                            selectedState.dateTo = temp;
                        }
                        selectedState.selectedDates = getDatesBetween(selectedState
                            .dateFrom, selectedState.dateTo);
                        const allDatesAvailable = selectedState.selectedDates.every(
                            date => {
                                if (unavailableEvents.some(event => {
                                        const eventStart = new Date(event
                                            .start);
                                        const eventEnd = new Date(event.end);
                                        const currentDate = new Date(date);
                                        return currentDate >= eventStart &&
                                            currentDate <= eventEnd;
                                    })) {
                                    return false;
                                }
                                if (isPerItem && addon.billing_cycle ===
                                    'per_day') {
                                    const availableQuantity =
                                        getAvailableQuantityForDate(addonId, date,
                                            addon.quantity || 0);
                                    return availableQuantity > 0;
                                }
                                return true;
                            });
                        if (!allDatesAvailable) {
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
                    const updatedSelectedEvents = selectedState.selectedDates.map(
                        date => ({
                            start: date,
                            backgroundColor: '#28a745',
                            borderColor: '#28a745',
                            display: 'background'
                        }));
                    calendar.removeAllEvents();
                    calendar.addEventSource([...unavailableEvents, ...quantityEvents,
                        ...updatedSelectedEvents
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

function updatePerItemInputs(addonId, hasSelectedDates) {
    const quantityInput = document.querySelector(`input[name="addon_quantity[${addonId}]"].per-item-quantity`);
    const checkboxInput = document.querySelector(
        `input[name="addon_checkbox[${addonId}]"][data-billing-cycle="per_day"]`);
    if (quantityInput) {
        quantityInput.disabled = !hasSelectedDates;
        if (!hasSelectedDates) {
            quantityInput.value = 0;
        }
    }
    if (checkboxInput) {
        checkboxInput.disabled = !hasSelectedDates;
        if (!hasSelectedDates) {
            checkboxInput.checked = false;
        }
    }
}

function getAvailableQuantityForDate(addonId, date, defaultQuantity) {
    const reservationData = window.perItemQuantityData[addonId] || [];
    let availableQuantity = defaultQuantity;
    reservationData.forEach(reservation => {
        const resStart = new Date(reservation.date_from);
        const resEnd = new Date(reservation.date_to);
        const checkDate = new Date(date);
        if (checkDate >= resStart && checkDate <= resEnd) {
            if (reservation.remaining_quantity < availableQuantity) {
                availableQuantity = reservation.remaining_quantity;
            }
        }
    });
    return availableQuantity;
}

function getDatesBetween(startDate, endDate) {
    const dates = [];
    const start = new Date(startDate);
    const end = new Date(endDate);
    const current = new Date(start);
    while (current <= end) {
        dates.push(current.toISOString().split('T')[0]);
        current.setDate(current.getDate() + 1);
    }
    return dates;
}

function updateSelectedDatesDisplay(addonId, selectedState) {
    const displayEl = document.querySelector(`#selected_dates_display-${addonId} .selected-dates-text`);
    const daysCountEl = document.querySelector(`#selected_dates_display-${addonId} .days-count-text`);
    const dateFromInput = document.getElementById(`addon_date_from-${addonId}`);
    const dateToInput = document.getElementById(`addon_date_to-${addonId}`);
    const selectedDatesInput = document.getElementById(`addon_selected_dates-${addonId}`);
    if (!displayEl || !daysCountEl) return;
    const daysCount = selectedState.selectedDates.length;
    if (selectedState.dateFrom && !selectedState.dateTo) {
        selectedState.dateTo = selectedState.dateFrom;
    }
    if (selectedState.dateFrom && selectedState.dateTo) {
        displayEl.textContent = `${selectedState.dateFrom} to ${selectedState.dateTo}`;
        daysCountEl.textContent = `${daysCount} days`;
        if (dateFromInput) dateFromInput.value = selectedState.dateFrom;
        if (dateToInput) dateToInput.value = selectedState.dateTo;
        if (selectedDatesInput) selectedDatesInput.value = JSON.stringify(selectedState.selectedDates);
    } else if (selectedState.dateFrom) {
        displayEl.textContent = `${selectedState.dateFrom} (select end date)`;
        daysCountEl.textContent = '1 day';
        if (dateFromInput) dateFromInput.value = selectedState.dateFrom;
        if (dateToInput) dateToInput.value = selectedState.dateFrom;
        if (selectedDatesInput) selectedDatesInput.value = JSON.stringify([selectedState.dateFrom]);
    } else {
        displayEl.textContent = 'None';
        daysCountEl.textContent = '0 days';
        if (dateFromInput) dateFromInput.value = '';
        if (dateToInput) dateToInput.value = '';
        if (selectedDatesInput) selectedDatesInput.value = '';
    }
    updateNightsInput(addonId, daysCount);
}

function updateNightsInput(addonId, daysCount) {
    const nightsInput = document.querySelector(`input[name="addon_nights[${addonId}]"]`);
    if (nightsInput) {
        nightsInput.value = daysCount;
    }
}

function lockPerContractControlsByCapacity(addonId) {
    const addonsData = page.filteredAddons;
    const addon = addonsData[addonId];
    if (!addon || addon.billing_cycle !== 'per_contract') return;

    if (addon.price_type === 'flat_rate') return;

    const rem = (window.perContractRemainingCapacity && window.perContractRemainingCapacity[addonId] != null) ?
        parseInt(window.perContractRemainingCapacity[addonId]) : null;

    const checkbox = document.querySelector(`input[name="addon_checkbox[${addonId}]"]`);
    const qtyInput = document.querySelector(`input[name="addon_quantity[${addonId}]"]`);
    const outOfCapacity = (rem === 0);

    if (checkbox) {
        checkbox.disabled = outOfCapacity || checkbox.disabled;
        if (outOfCapacity) checkbox.checked = false;
        checkbox.title = outOfCapacity ? 'No remaining capacity' : '';
    }
    if (qtyInput) {
        qtyInput.disabled = outOfCapacity || qtyInput.disabled;
        if (outOfCapacity) qtyInput.value = 0;
        qtyInput.title = outOfCapacity ? 'No remaining capacity' : '';
    }
}

function lockPerItemPerContractByQuantity(addonId) {
    const addonsData = page.filteredAddons;
    const addon = addonsData[addonId];
    if (!addon) return;
    if (addon.price_type !== 'per_item' || addon.billing_cycle !== 'per_contract') return;
    const qtyAvailable = parseInt(addon.quantity ?? 0);
    const checkbox = document.querySelector(`input[name="addon_checkbox[${addonId}]"]`);
    const qtyInput = document.querySelector(`input[name="addon_quantity[${addonId}]"]`);
    if (checkbox && !addon.is_based_on_quantity) {
        if (qtyAvailable > 0) {
            checkbox.disabled = false;
            checkbox.removeAttribute('disabled');
            checkbox.title = '';
        } else {
            checkbox.disabled = true;
            checkbox.checked = false;
            checkbox.title = 'No items available';
        }
    }
    if (qtyInput && addon.is_based_on_quantity) {
        if (qtyAvailable > 0) {
            qtyInput.disabled = false;
            qtyInput.removeAttribute('disabled');
            qtyInput.max = qtyAvailable;
            if ((parseInt(qtyInput.value) || 0) > qtyAvailable) {
                qtyInput.value = qtyAvailable;
            }
            qtyInput.title = '';
        } else {
            qtyInput.disabled = true;
            qtyInput.value = 0;
            qtyInput.title = 'No items available';
        }
    }
}

function updateAddonControls() {
    const {
        facilityStart,
        facilityEnd
    } = getFacilityDates();
    const hasValidDateRange = facilityStart && facilityEnd;
    document.querySelectorAll('.addon-checkbox').forEach(checkbox => {
        const isPerDay = (checkbox.getAttribute('data-billing-cycle') === 'per_day');
        if (isPerDay) {
            checkbox.disabled = !hasValidDateRange;
            if (!hasValidDateRange) checkbox.checked = false;
        }
    });
    document.querySelectorAll('.addon-quantity').forEach(input => {
        const isPerDay = (input.getAttribute('data-billing-cycle') === 'per_day');
        if (isPerDay) {
            input.disabled = !hasValidDateRange;
            if (!hasValidDateRange) input.value = 0;
        }
    });
    document.querySelectorAll('.nights-input').forEach(input => {
        const isPerNight = (input.getAttribute('data-price-type') === 'per_night');
        if (isPerNight) {
            input.disabled = !hasValidDateRange;
            if (!hasValidDateRange) input.value = 1;
        }
    });
    const addonsData = page.filteredAddons;
    Object.keys(addonsData).forEach(id => {
        lockPerContractControlsByCapacity(id);
        lockPerItemPerContractByQuantity(id);
    });
}

function validatePerItemQuantity(input, addonId) {
    const addonData = page.filteredAddons;
    const addon = addonData[addonId];
    if (!addon || addon.price_type !== 'per_item') return true;
    const inputValue = parseInt(input.value) || 0;
    if (addon.billing_cycle === 'per_contract') {
        if (addon.quantity !== null && typeof addon.quantity !== 'undefined') {
            const limit = parseInt(addon.quantity);
            if (inputValue > limit) {
                Swal.fire({
                    icon: 'error',
                    title: 'Quantity Limit Exceeded',
                    text: `Only ${limit} items available. You entered ${inputValue}.`,
                    confirmButtonColor: '#3085d6'
                }).then(() => {
                    input.value = limit;
                    input.focus();
                });
                return false;
            }
        }
        return true;
    }
    if (addon.billing_cycle !== 'per_day') return true;
    const selectedState = window.addonSelectedDates[addonId];
    if (!selectedState || selectedState.selectedDates.length === 0) {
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
    const perItemQuantityData = window.perItemQuantityData[addonId] || [];
    let minAvailableQuantity = addon.quantity || 0;
    selectedState.selectedDates.forEach(date => {
        let dateAvailableQuantity = addon.quantity || 0;
        perItemQuantityData.forEach(reservation => {
            const resStart = new Date(reservation.date_from);
            const resEnd = new Date(reservation.date_to);
            const checkDate = new Date(date);
            if (checkDate >= resStart && checkDate <= resEnd) {
                if (reservation.remaining_quantity < dateAvailableQuantity) {
                    dateAvailableQuantity = reservation.remaining_quantity;
                }
            }
        });
        if (dateAvailableQuantity < minAvailableQuantity) {
            minAvailableQuantity = dateAvailableQuantity;
        }
    });
    if (inputValue > minAvailableQuantity) {
        Swal.fire({
            icon: 'error',
            title: 'Quantity Limit Exceeded',
            text: `Only ${minAvailableQuantity} items available for the selected dates. You entered ${inputValue}.`,
            confirmButtonColor: '#3085d6'
        }).then(() => {
            input.value = minAvailableQuantity;
            input.focus();
        });
        return false;
    }
    return true;
}

function validatePerNightQuantity(input, addonId) {
    const addonData = page.filteredAddons;
    const addon = addonData[addonId];
    if (!addon || addon.price_type !== 'per_night') return true;
    if (addon.quantity === null || typeof addon.quantity === 'undefined') return true;
    const inputValue = parseInt(input.value) || 0;
    const limit = parseInt(addon.quantity);
    if (inputValue > limit) {
        Swal.fire({
            icon: 'error',
            title: 'Quantity Limit Exceeded',
            text: `Only ${limit} available. You entered ${inputValue}.`,
            confirmButtonColor: '#3085d6'
        }).then(() => {
            input.value = limit;
            input.focus();
        });
        return false;
    }
    return true;
}

function validatePerUnitPerContractQuantity(input, addonId) {
    const addonsData = page.filteredAddons;
    const addon = addonsData[addonId];
    if (!addon) return true;
    if (addon.price_type !== 'per_unit') return true;
    if (addon.billing_cycle !== 'per_contract') return true;
    const inputValue = parseInt(input.value) || 0;
    const hardCap = (addon.capacity != null) ? parseInt(addon.capacity) : null;
    const contractCap = (window.perContractRemainingCapacity && window.perContractRemainingCapacity[addonId] !=
        null) ? parseInt(window.perContractRemainingCapacity[addonId]) : null;
    const limits = [hardCap, contractCap].filter(v => v != null);
    const limit = limits.length ? Math.min(...limits) : null;
    if (limit != null && inputValue > limit) {
        Swal.fire({
            icon: 'error',
            title: 'Quantity Limit Exceeded',
            text: `Only ${limit} units available for this add-on.`,
            confirmButtonColor: '#3085d6'
        }).then(() => {
            input.value = Math.max(0, limit);
            input.focus();
        });
        return false;
    }
    return true;
}

function calculatePerNightPrice(addonId, basePrice, quantity, nights) {
    const addonData = page.filteredAddons;
    const addon = addonData[addonId];
    if (!addon || addon.price_type !== 'per_night') return 0;
    let total = basePrice * nights;
    if (addon.is_based_on_quantity && quantity > 0) {
        total = total * quantity;
    }
    return total;
}

function initializeAddonsScript() {
    let addonsData;
    try {
        addonsData = page.filteredAddons;
        if (!addonsData) return;
    } catch (e) {
        return;
    }
    let savedAddonsState = {
        checkboxes: {},
        quantities: {},
        nights: {},
        dateFrom: {},
        dateTo: {}
    };
    window.savedAddonsState = savedAddonsState;

    function validateCheckboxRequired(addonId) {
        const addonData = page.filteredAddons;
        const addon = addonData[addonId];

        if (addon && addon.price_type === 'flat_rate' && addon.billing_cycle === 'per_contract') {
            return true;
        }

        if (!addon || addon.billing_cycle !== 'per_contract') return true;

        const checkbox = document.querySelector(`input[name="addon_checkbox[${addonId}]"]`);
        const quantityInput = document.querySelector(`input[name="addon_quantity[${addonId}]"]`);
        if (checkbox && !addon.is_based_on_quantity) return checkbox.checked;
        if (quantityInput && addon.is_based_on_quantity) return parseInt(quantityInput.value) > 0;
        return true;
    }

    function saveCurrentTempState() {
        const addonsData = page.filteredAddons;
        document.querySelectorAll('.addon-checkbox').forEach(checkbox => {
            const addonId = checkbox.getAttribute('data-addon-id');
            const addon = addonsData[addonId];
            if (!checkbox.disabled && validateCheckboxRequired(addonId)) {
                savedAddonsState.checkboxes[addonId] = checkbox.checked;
            } else {
                savedAddonsState.checkboxes[addonId] = false;
            }
        });
        document.querySelectorAll('.addon-quantity').forEach(input => {
            const addonId = input.getAttribute('data-addon-id');
            const addon = addonsData[addonId];
            if (!input.disabled && validateCheckboxRequired(addonId)) {
                savedAddonsState.quantities[addonId] = parseInt(input.value) || 0;
            } else {
                savedAddonsState.quantities[addonId] = 0;
            }
        });
        document.querySelectorAll('.nights-input').forEach(input => {
            const addonId = input.getAttribute('data-addon-id');
            if (!input.disabled) {
                savedAddonsState.nights[addonId] = parseInt(input.value) || 1;
            }
        });
        Object.keys(window.addonSelectedDates).forEach(addonId => {
            const selectedState = window.addonSelectedDates[addonId];
            savedAddonsState.dateFrom[addonId] = selectedState.dateFrom;
            savedAddonsState.dateTo[addonId] = selectedState.dateTo;
        });
    }

    function updateSelectedAddonsDisplay() {
        const selectedAddonsDisplay = document.getElementById('selected-addons-display');
        if (!selectedAddonsDisplay) return;
        let selectedAddons = [];
        for (let addonId in savedAddonsState.checkboxes) {
            if (savedAddonsState.checkboxes[addonId]) {
                const addon = addonsData[addonId];
                if (addon) {
                    let totalPrice = parseFloat(addon.base_price);
                    let days = savedAddonsState.nights[addonId] || 1;
                    let dateFrom = savedAddonsState.dateFrom[addonId] || '';
                    let dateTo = savedAddonsState.dateTo[addonId] || '';
                    if (addon.price_type === 'per_night') {
                        totalPrice = calculatePerNightPrice(addonId, addon.base_price, 0, days);
                    } else if (addon.billing_cycle === 'per_day' && (addon.price_type === 'per_unit' || addon
                            .price_type === 'flat_rate' || addon.price_type === 'per_item')) {
                        totalPrice = totalPrice * days;
                    }
                    selectedAddons.push({
                        name: addon.name,
                        price: totalPrice,
                        days: days,
                        dateFrom: dateFrom,
                        dateTo: dateTo,
                        addonId: addonId,
                        price_type: addon.price_type,
                        billing_cycle: addon.billing_cycle
                    });
                }
            }
        }
        for (let addonId in savedAddonsState.quantities) {
            const quantity = savedAddonsState.quantities[addonId];
            if (quantity > 0) {
                const addon = addonsData[addonId];
                if (addon) {
                    let totalPrice = parseFloat(addon.base_price);
                    let days = savedAddonsState.nights[addonId] || 1;
                    let dateFrom = savedAddonsState.dateFrom[addonId] || '';
                    let dateTo = savedAddonsState.dateTo[addonId] || '';
                    if (addon.price_type === 'per_night') {
                        totalPrice = calculatePerNightPrice(addonId, addon.base_price, quantity, days);
                    } else if (addon.billing_cycle === 'per_day') {
                        if (addon.price_type === 'per_unit') {
                            totalPrice = totalPrice * quantity * days;
                        } else if (addon.price_type === 'per_item') {
                            totalPrice = totalPrice * quantity * days;
                        } else {
                            totalPrice = totalPrice * quantity * days;
                        }
                    } else {
                        if (addon.price_type === 'per_unit') {
                            totalPrice = totalPrice * quantity;
                        } else if (addon.price_type === 'per_item') {
                            totalPrice = totalPrice * quantity;
                        } else {
                            totalPrice = totalPrice * quantity;
                        }
                    }
                    selectedAddons.push({
                        name: addon.name,
                        price: totalPrice,
                        quantity: quantity,
                        days: days,
                        dateFrom: dateFrom,
                        dateTo: dateTo,
                        addonId: addonId,
                        price_type: addon.price_type,
                        billing_cycle: addon.billing_cycle
                    });
                }
            }
        }
        const parentContainer = selectedAddonsDisplay.parentNode;
        const existingRows = parentContainer.querySelectorAll('.row');
        existingRows.forEach(row => {
            if (row.querySelector('.client-type')) {
                row.remove();
            }
        });
        if (selectedAddons.length > 0) {
            const rowContainer = document.createElement('div');
            rowContainer.className = 'row';
            selectedAddons.forEach((addon) => {
                const colElement = document.createElement('div');
                colElement.className = 'col-md-6';
                const addonElement = document.createElement('div');
                addonElement.className = 'client-type';
                addonElement.style.cssText = `
        margin-bottom: 15px;
        padding: 15px;
        min-height: 100px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        border-radius: 8px;
        background: #f3f4f6;
        border: 1px solid #e5e7eb;
        box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    `;
                let quantityHtml = addon.quantity ? `Qty: ${addon.quantity}` : '&nbsp;';
                let daysHtml = addon.days && addon.billing_cycle === 'per_day' && addon.price_type !==
                    'per_item' ? `Days: ${addon.days}` : '';
                let dateRangeHtml = '';
                if (addon.dateFrom && addon.dateTo && addon.billing_cycle === 'per_day') {
                    dateRangeHtml = `<div style="font-size: 0.9em; color: #059669; margin-bottom: 2px;">
                Dates: ${addon.dateFrom} to ${addon.dateTo}
            </div>`;
                } else if (addon.dateFrom && addon.billing_cycle === 'per_day') {
                    dateRangeHtml = `<div style="font-size: 0.9em; color: #059669; margin-bottom: 2px;">
                Date: ${addon.dateFrom}
            </div>`;
                }
                addonElement.innerHTML = `
        <div style="font-weight: 600; margin-bottom: 4px; color: #111827;">
            Name: ${addon.name}
        </div>
        <div style="font-weight: 500; margin-bottom: 4px; color: #0066cc;">
            Price: ₱${addon.price.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}
        </div>
        ${dateRangeHtml}
        <div style="font-size: 0.9em; color: #374151; margin-bottom: 2px;">
            ${quantityHtml}
        </div>
        ${daysHtml ? `<div style="font-size: 0.9em; color: #374151;">${daysHtml}</div>` : ''}
    `;
                colElement.appendChild(addonElement);
                rowContainer.appendChild(colElement);
            });
            parentContainer.insertBefore(rowContainer, selectedAddonsDisplay);
        }
    }
    const modalElement = document.getElementById('addonsModal');
    if (modalElement) {
        modalElement.addEventListener('show.bs.modal', function() {
            setTimeout(() => {
                initializeAllCalendars();
                updateAddonControls();
            }, 100);
        });
        modalElement.addEventListener('shown.bs.modal', function() {
            setTimeout(() => {
                Object.values(window.addonCalendars).forEach(calendar => {
                    if (calendar) {
                        calendar.updateSize();
                    }
                });
            }, 100);
        });
        const saveBtn = document.querySelector('#addonsModal .btn-primary[data-bs-dismiss="modal"]');
        if (saveBtn) {
            saveBtn.addEventListener('click', function() {
                saveCurrentTempState();
                updateSelectedAddonsDisplay();
            });
        }
    }
    const accordions = document.querySelectorAll('.accordion-collapse');
    accordions.forEach(accordion => {
        accordion.addEventListener('shown.bs.collapse', function() {
            const addonId = this.id.replace('perUnitCollapse', '').replace('perNightCollapse', '')
                .replace('perItemCollapse', '').replace('flatRateCollapse', '');
            const calendar = window.addonCalendars[addonId];
            if (calendar) {
                setTimeout(() => {
                    calendar.updateSize();
                }, 150);
            }
        });
    });
    document.addEventListener('input', function(e) {
        if (e.target.classList.contains('addon-quantity')) {
            const addonId = e.target.getAttribute('data-addon-id');
            if (addonId) {
                setTimeout(() => validatePerItemQuantity(e.target, addonId), 100);
                setTimeout(() => validatePerUnitPerContractQuantity(e.target, addonId), 110);
            }
        }
        if (e.target.classList.contains('per-night-quantity')) {
            const addonId = e.target.getAttribute('data-addon-id');
            if (addonId) {
                setTimeout(() => validatePerNightQuantity(e.target, addonId), 50);
            }
        }
    });
    updateAddonControls();
}
