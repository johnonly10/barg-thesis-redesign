import { debounce } from '@/utils/debounce';
import { capitalize, escapeHtml } from '@/utils/html';
import { notify } from '@/components/notify';

const DEFAULT_SORT = 'newest';
const APPLY_LABEL = '<i class="icon-filter me-1"></i> Apply Filters';
const LOADING_LABEL = '<span class="spinner-border spinner-border-sm me-1"></span>Loading…';

/**
 * Admin list with a search box, filters, status tabs and pages, all updated without a reload.
 *
 * The server answers with { [name]: rows, pagination, count, mobile? } as HTML parts.
 *
 * @param {object} options
 * @param {string} options.url      address of the list
 * @param {string} options.name     name of the rows in the response and in the target ids
 * @param {string} options.search   selector of the search box
 * @param {string} options.noun     what a row is, for messages
 * @param {object} [options.filters]    { fieldId: label }; the id is also the query parameter
 * @param {object} [options.dateRange]  { select, from, to } ids of a range with a "custom" choice
 * @param {string} [options.status]     query parameter of the status tabs
 * @param {object} [options.params]     fixed query parameters
 * @param {Function} [options.onUpdate] called after new rows are shown
 */
export function initListPage({ url, name, search, noun, filters = {}, dateRange, status, params = {}, onUpdate }) {
    const $search = $(search);
    const field = (id) => $(`#${id}`);
    const customRange = () => dateRange && field(dateRange.select).val() === 'custom';
    const activeStatus = () => $('.status-filter-btn.active').data('status') ?? '';
    const hasFilters = $('#filterContainer').length > 0;
    let request;

    function setStatus(value) {
        $('.status-filter-btn').removeClass('active').attr('aria-pressed', 'false')
            .filter((_, button) => (button.dataset.status ?? '') === value).addClass('active').attr('aria-pressed', 'true');
    }

    function query() {
        const values = { ...params, search: $search.val().trim() };

        if (status) values[status] = activeStatus();
        Object.keys(filters).forEach((id) => { values[id] = field(id).val(); });
        if (dateRange && !customRange()) {
            values[dateRange.from] = '';
            values[dateRange.to] = '';
        }
        if (values.sort_by === DEFAULT_SORT) values.sort_by = '';

        return new URLSearchParams(Object.entries(values).filter(([, value]) => value !== '' && value != null));
    }

    function setLoading(loading) {
        $('#loading-indicator').toggle(loading);
        $('.filter-select, .status-filter-btn').prop('disabled', loading);
        $('#applyFilters').prop('disabled', loading).html(loading ? LOADING_LABEL : APPLY_LABEL);
    }

    function load(address, { announce = false } = {}) {
        request?.abort();
        setLoading(true);

        const current = $.ajax({ url: address, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        request = current;

        current
            .done((response) => {
                $(`#js-${name}-partial-target`).html(response[name]);
                $(`#js-${name}-partial-target-pagination`).html(response.pagination);
                if (response.mobile !== undefined) $(`#js-${name}-mobile-target`).html(response.mobile);

                window.history.pushState({}, '', address);
                showActiveFilters();
                onUpdate?.();

                if (announce && response.count !== undefined) {
                    notify(`Found ${response.count} ${noun}(s)`, 'info', 2000);
                }
            })
            .fail((_, reason) => {
                if (reason !== 'abort') notify(`The ${noun} list could not be loaded. Please try again.`, 'error');
            })
            .always(() => {
                if (request === current) setLoading(false);
            });
    }

    function applyFilters() {
        const text = query().toString();
        load(text ? `${url}?${text}` : url, { announce: true });
    }

    function clear(filter) {
        if (filter === 'search') {
            $search.val('');
        } else if (filter === status) {
            setStatus('');
        } else {
            field(filter).val(filter === 'sort_by' ? DEFAULT_SORT : '');
        }

        if (filter === dateRange?.select) {
            field(dateRange.from).val('');
            field(dateRange.to).val('');
            $('.date-range-inputs').removeClass('active');
        }
    }

    function clearAll() {
        ['search', status, ...Object.keys(filters)].filter(Boolean).forEach(clear);
        applyFilters();
    }

    function describe(filter, value, all) {
        if (filter === 'search') return `Search: "${value}"`;
        if (filter === status) return `Status: ${capitalize(value)}`;
        if (filter === dateRange?.select && value === 'custom') {
            return `${filters[filter]}: ${all.get(dateRange.from) || 'start'} to ${all.get(dateRange.to) || 'end'}`;
        }

        const $field = field(filter);

        return `${filters[filter]}: ${$field.is('select') ? $field.find('option:selected').text().trim() : value}`;
    }

    function showActiveFilters() {
        if (!hasFilters) return;

        const all = new URLSearchParams(window.location.search);
        const shown = ['search', status, ...Object.keys(filters)].filter((filter) => {
            const isRangePart = dateRange && [dateRange.from, dateRange.to].includes(filter);

            return filter && !isRangePart && all.get(filter) && !(filter === 'sort_by' && all.get(filter) === DEFAULT_SORT);
        });

        $('#filterTags').html(shown.map((filter) => `
            <span class="filter-tag">
                ${escapeHtml(describe(filter, all.get(filter), all))}
                <button type="button" data-remove-filter="${filter}" aria-label="Remove filter"><i class="icon-x"></i></button>
            </span>`).join(''));

        const label = `${shown.length} filter${shown.length === 1 ? '' : 's'}`;
        $('#activeFiltersCount').text(`${label} active:`);
        $('#filterBadge').text(shown.length);
        $('#filterBadge, #activeFiltersRow, #clearAllFilters').prop('hidden', !shown.length);
    }

    function toggleFilters() {
        const open = !$('#filterContainer').hasClass('show');

        $('#filterContainer').toggleClass('show', open).stop(true, true)[open ? 'slideDown' : 'slideUp'](200);
        $('#filterToggle').attr('aria-expanded', String(open))
            .find('i').toggleClass('icon-x-circle', open).toggleClass('icon-filter', !open);
    }

    $search.on('input', debounce(applyFilters));
    $search.closest('form').on('submit', (event) => {
        event.preventDefault();
        applyFilters();
    });

    $('#searchButton, #applyFilters').on('click', applyFilters);
    $('#clearAllFilters, #resetFilters').on('click', clearAll);
    $('#filterToggle').on('click', toggleFilters);
    $('#filterTags').on('click', '[data-remove-filter]', function () {
        clear(this.dataset.removeFilter);
        applyFilters();
    });

    $('.status-filter-btn').on('click', function () {
        setStatus(this.dataset.status ?? '');
        applyFilters();
    });

    const rangeParts = dateRange ? [dateRange.from, dateRange.to] : [];

    Object.keys(filters).filter((id) => !rangeParts.includes(id)).forEach((id) => {
        field(id).on('change', () => {
            if (id === dateRange?.select) {
                $('.date-range-inputs').toggleClass('active', customRange());
                if (!customRange()) rangeParts.forEach((part) => field(part).val(''));
            }
            applyFilters();
        });
    });
    rangeParts.forEach((id) => field(id).on('change', () => customRange() && applyFilters()));

    $(document).on('click', `#js-${name}-partial-target-pagination .pagination a`, function (event) {
        event.preventDefault();
        load(this.href);
    });

    $(document).on('keydown', (event) => {
        if (!hasFilters || $('.modal.show, .swal2-shown').length) return;

        const command = event.ctrlKey || event.metaKey;

        if (command && event.key === 'Enter') {
            event.preventDefault();
            applyFilters();
        } else if (command && event.key.toLowerCase() === 'f') {
            event.preventDefault();
            if (!$('#filterContainer').hasClass('show')) toggleFilters();
            $search.trigger('focus');
        } else if (event.key === 'Escape' && $('#filterTags').children().length) {
            clearAll();
        }
    });

    window.addEventListener('popstate', () => window.location.reload());

    if (status) setStatus(new URLSearchParams(window.location.search).get(status) ?? activeStatus());
    showActiveFilters();

    return { applyFilters };
}
