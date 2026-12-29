/**
 * A fixed period is applied at once. Changing a date switches to "Custom dates",
 * and the dates of a fixed period are not sent, so the address stays valid next month.
 */
export function initRangeFilter() {
    document.querySelectorAll('[data-range-filter]').forEach((filter) => {
        const form = filter.closest('form');
        const preset = filter.querySelector('[name="range"]');
        const dates = [...filter.querySelectorAll('[type="date"]')];

        preset.addEventListener('change', () => {
            if (preset.value === 'custom') {
                dates[0].focus();
            } else {
                form.requestSubmit();
            }
        });

        dates.forEach((date) => date.addEventListener('change', () => { preset.value = 'custom'; }));

        form.addEventListener('submit', () => {
            // Empty and unused fields only make the address longer.
            [...form.elements].filter((field) => field.name && field.value === '').forEach((field) => { field.disabled = true; });
            if (preset.value !== 'custom') dates.forEach((date) => { date.disabled = true; });
        });
    });

    // Fields stay disabled when the browser restores the page after "back".
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('[data-range-filter]').forEach((filter) => {
            [...filter.closest('form').elements].forEach((field) => { field.disabled = false; });
        });
    });
}
