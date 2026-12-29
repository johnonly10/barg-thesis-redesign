let selectedDate = null;
let philHolidays = [];
let fullyBookedDates = {}; // Store fully booked dates

// Helper function to format date consistently (avoid timezone issues)
function formatDateString(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

// Fetch slot availability for the entire month
async function fetchMonthSlotAvailability(year, month) {
    try {
        const startDate = new Date(year, month, 1);
        const endDate = new Date(year, month + 1, 0);

        const datePromises = [];

        // Create array of dates to check
        for (let d = new Date(startDate); d <= endDate; d.setDate(d.getDate() + 1)) {
            const dateStr = formatDateString(d);

            datePromises.push(
                fetch(`/api/slots?date=${dateStr}`)
                .then(res => res.json())
                .then(data => ({
                    date: dateStr,
                    slots: data
                }))
            );
        }

        const results = await Promise.all(datePromises);

        fullyBookedDates = {};
        results.forEach(result => {
            const [y, m, d] = result.date.split('-').map(Number);
            const dateObj = new Date(y, m - 1, d);
            if (!isDateDisabled(dateObj)) {
                const slotValues = Object.values(result.slots);
                const allSlotsFull = slotValues.length > 0 && slotValues.every(count => count === 0);
                if (allSlotsFull) {
                    fullyBookedDates[result.date] = true;
                }
            }
        });

        return fullyBookedDates;
    } catch (error) {
        console.error('Error fetching month slot availability:', error);
        return {};
    }
}

async function initializeCalendar() {
    const today = new Date();
    // Orders can be picked up until the end of next month. The end of the range itself is not included.
    const rangeEnd = new Date(today.getFullYear(), today.getMonth() + 2, 1);

    try {
        const years = [...new Set([today.getFullYear(), new Date(rangeEnd - 1).getFullYear()])];
        const lists = await Promise.all(years.map((year) =>
            fetch(`https://date.nager.at/api/v3/PublicHolidays/${year}/PH`).then((response) => response.json())));
        philHolidays = lists.flat().map(h => ({
            date: h.date,
            name: h.localName || h.name
        }));
    } catch (err) {
        console.error("Holiday API error:", err);
        philHolidays = [];
    }

    await fetchMonthSlotAvailability(today.getFullYear(), today.getMonth());

    const calendarEl = document.getElementById('calendar');

    const minDate = new Date(today);
    minDate.setDate(today.getDate() + 3);
    const minDateStr = formatDateString(minDate);

    const calendar = new FullCalendar.Calendar(calendarEl, {
        aspectRatio: window.innerWidth < 768 ? 1.0 : window.innerWidth < 992 ? 1.3 : 1.6,
        initialView: 'dayGridMonth',
        selectable: true,
        dateClick: dateClick,
        height: 'auto',
        contentHeight: 'auto',
        validRange: {
            start: minDateStr,
            end: formatDateString(rangeEnd),
        },
        selectAllow: function(selectInfo) {
            return !isDateDisabled(selectInfo.start);
        },
        dayCellClassNames: function(arg) {
            const dateStr = formatDateString(arg.date);
            let classes = [];

            if (philHolidays.some(h => h.date === dateStr)) {
                classes.push('fc-holiday');
            }
            if (isDateDisabled(arg.date)) {
                classes.push('fc-disabled-day');
            }
            if (fullyBookedDates[dateStr]) {
                classes.push('fc-fully-booked');
            }
            return classes;
        },
        dayCellDidMount: function(info) {
            const dateStr = formatDateString(info.date);

            const holiday = philHolidays.find(h => h.date === dateStr);
            if (holiday) {
                const holidayDiv = document.createElement("div");
                holidayDiv.classList.add("holiday-label");
                holidayDiv.textContent = holiday.name;
                info.el.appendChild(holidayDiv);
            }

            // Add "FULLY BOOKED" label for fully booked dates
            if (fullyBookedDates[dateStr] && !isDateDisabled(info.date)) {
                const bookedDiv = document.createElement("div");
                bookedDiv.classList.add("fully-booked-label");
                bookedDiv.innerHTML = '<i class="fas fa-ban"></i> FULL';
                info.el.appendChild(bookedDiv);
            }
        },
        datesSet: async function(info) {
            // Fetch slot availability when month changes
            const currentDate = info.view.currentStart;
            await fetchMonthSlotAvailability(currentDate.getFullYear(), currentDate.getMonth());
            calendar.render();
        },
        windowResize: function(view) {
            calendar.setOption('aspectRatio', window.innerWidth < 768 ? 1.0 :
                window.innerWidth < 992 ? 1.3 : 1.6);
        }
    });

    calendar.render();

    // Handle time slot selection
    $(document).on('click', '.time-btn', function() {
        if ($(this).prop('disabled')) {
            return;
        }

        $('.time-btn').removeClass('active');
        $(this).addClass('active');

        const time = $(this).data('time');
        const slots = window.slotAvailability?.[time] ?? 0;

        $('#selectedSlots').text(slots).toggleClass('text-danger', slots === 0);
        $('#slotDisplay').removeClass('d-none');
        $('#time_slot').val(time);

        const selectedISODate = $('#reservation_date').val();
        if (selectedISODate) {
            const formattedDate = new Date(selectedISODate + 'T00:00:00').toLocaleDateString(
                'en-US', {
                    year: 'numeric',
                    month: 'long',
                    day: '2-digit'
                });
            $('#displayDate').text(formattedDate);
        }
        $('#displayTime').text(time);

        toggleSubmitButton();
    });
}

function isValidDay(date) {
    const day = date.getDay();
    return day >= 1 && day <= 4;
}


function isTooEarly(date) {
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const minDate = new Date(today);
    minDate.setDate(today.getDate() + 3);

    const checkDate = new Date(date);
    checkDate.setHours(0, 0, 0, 0);

    return checkDate < minDate;
}

function isDateDisabled(date) {
    const dateStr = formatDateString(date);
    const isHoliday = philHolidays.some(h => h.date === dateStr);
    return isHoliday || isTooEarly(date) || !isValidDay(date);
}

function dateClick(info) {
    const clickedDate = info.date;

    if (isDateDisabled(clickedDate)) {
        return;
    }

    const calendarApi = info.view.calendar;

    if (clickedDate.getMonth() !== calendarApi.getDate().getMonth()) {
        calendarApi.gotoDate(clickedDate);
        return;
    }

    const dateStr = formatDateString(clickedDate);

    const isSameDate = selectedDate === dateStr;
    selectedDate = dateStr;

    if (isSameDate) {
        return;
    }

    $('#reservation_date').val(dateStr);
    $('#timeSlotContainer').removeClass('d-none');

    if (!isSameDate) {
        $('#time_slot').val('');
        $('#selectedSlots').text('0').removeClass('text-danger');
    }

    fetch(`/api/slots?date=${dateStr}`)
        .then(res => res.json())
        .then(data => {
            window.slotAvailability = data;
            const currentTime = $('#time_slot').val();

            $('.time-btn').each(function() {
                const time = $(this).data('time');
                const available = data[time] ?? 0;
                const isActive = time === currentTime && available > 0;

                $(this)
                    .prop('disabled', available === 0)
                    .toggleClass('disabled', available === 0)
                    .toggleClass('active', isActive)
                    .attr('title', `${available} slots left`);
            });

            const selectedSlotCount = window.slotAvailability?.[currentTime] ?? 0;
            $('#selectedSlots').text(selectedSlotCount).toggleClass('text-danger', selectedSlotCount === 0);
            $('#slotDisplay').toggleClass('d-none', selectedSlotCount === 0);
            toggleSubmitButton();
        })
        .catch(error => {
            console.error('Error fetching slots:', error);
        });

    $('.fc-day').removeClass('selected-date');
    setTimeout(() => {
        const selector = `.fc-day[data-date="${dateStr}"]`;
        $(selector).addClass('selected-date');
    }, 0);

    calendarApi.unselect();
}

function toggleSubmitButton() {
    const date = $('#reservation_date').val();
    const time = $('#time_slot').val();
    $('#placeReservationBtn').prop('disabled', !(date && time));
}


document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form[name="checkout-form"]');
    const placeBtn = document.getElementById('placeReservationBtn');

    placeBtn.addEventListener('click', function() {
        if (placeBtn.disabled) {
            return;
        }
        Swal.fire({
            title: 'Confirm Reservation',
            html: `
        <p class="mb-0 text-danger">
            <strong>NOTE:</strong> This order will be <strong>automatically canceled</strong> if payment is not made
            within 24 hours based on your <strong>reservation date</strong>.
        </p>
    `,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, place my reservation',
            cancelButtonText: 'Review my order',
            reverseButtons: true,
            focusCancel: true
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });
    initializeCalendar();
});
