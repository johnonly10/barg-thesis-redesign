{{-- Search box and filter panel of an admin list; the behaviour is in resources/js/modules/list-page.js --}}
@props(['searchId', 'placeholder'])

<div class="list-toolbar">
    <form class="list-toolbar__search" role="search">
        <i class="icon-search" aria-hidden="true"></i>
        <input type="search" id="{{ $searchId }}" name="search" class="form-control" placeholder="{{ $placeholder }}"
            aria-label="{{ $placeholder }}" value="{{ request('search') }}" autocomplete="off">
    </form>

    <div class="list-toolbar__buttons">
        <button class="btn btn-outline-primary" id="filterToggle" type="button" aria-expanded="false"
            aria-controls="filterContainer">
            <i class="icon-filter"></i> Filters
            <span class="list-toolbar__count" id="filterBadge" hidden></span>
        </button>
        <button class="btn btn-outline-secondary" id="clearAllFilters" type="button" hidden>
            <i class="icon-x-circle"></i> Clear all
        </button>
        {{ $actions ?? '' }}
    </div>
</div>

<div class="filter-panel" id="filterContainer">
    <div class="row g-3">
        {{ $slot }}
    </div>
    <div class="filter-panel__actions">
        <button class="btn btn-primary" id="applyFilters" type="button">
            <i class="icon-filter me-1"></i> Apply Filters
        </button>
        <button class="btn btn-outline-secondary" id="resetFilters" type="button">
            <i class="icon-refresh-cw me-1"></i> Reset
        </button>
    </div>
</div>

<div class="active-filters" id="activeFiltersRow" hidden>
    <span id="activeFiltersCount"></span>
    <div id="filterTags"></div>
</div>
