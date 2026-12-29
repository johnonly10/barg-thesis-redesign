@extends('layouts.admin')

@section('content')
    @vite('resources/css/pages/admin/contacts/index.css')

    <x-loading-overlay />

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <!-- Page header with breadcrumbs -->
            <x-admin.page-header title="All Messages" :crumbs="['All Messages' => null]" />

            <div class="wg-box">
                <x-admin.list-filters search-id="contact-search" placeholder="Search by name or email...">
                    <!-- Date Range Filter -->
                    <div class="col-md-6 col-lg-4">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Date Range</label>
                            <select name="date_filter" id="date_filter" class="filter-select form-select">
                                <option value="">All Time</option>
                                <option value="today"
                                    {{ request('date_filter') == 'today' ? 'selected' : '' }}>
                                    Today
                                </option>
                                <option value="7days"
                                    {{ request('date_filter') == '7days' ? 'selected' : '' }}>
                                    Last 7 Days
                                </option>
                                <option value="30days"
                                    {{ request('date_filter') == '30days' ? 'selected' : '' }}>
                                    Last 30 Days
                                </option>
                                <option value="custom"
                                    {{ request('date_filter') == 'custom' ? 'selected' : '' }}>
                                    Custom Range
                                </option>
                            </select>
                            <div
                                class="date-range-inputs {{ request('date_filter') == 'custom' ? 'active' : '' }}">
                                <input type="date" id="start_date" name="start_date"
                                    value="{{ request('start_date') }}" class="form-control"
                                    placeholder="Start Date">
                                <input type="date" id="end_date" name="end_date"
                                    value="{{ request('end_date') }}" class="form-control"
                                    placeholder="End Date">
                            </div>
                        </div>
                    </div>

                    <!-- Sort By -->
                    <div class="col-md-6 col-lg-4">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Sort By</label>
                            <select name="sort_by" id="sort_by" class="filter-select form-select">
                                <option value="newest"
                                    {{ request('sort_by', 'newest') == 'newest' ? 'selected' : '' }}>
                                    Newest First
                                </option>
                                <option value="oldest" {{ request('sort_by') == 'oldest' ? 'selected' : '' }}>
                                    Oldest First
                                </option>
                                <option value="replied"
                                    {{ request('sort_by') == 'replied' ? 'selected' : '' }}>
                                    Recently Replied
                                </option>
                            </select>
                        </div>
                    </div>
                </x-admin.list-filters>

                <!-- Card-based layout for messages -->
                <div id="js-contacts-partial-target">
                    @include('admin.contacts.partials.cards', ['contacts' => $contacts])
                </div>

                <div class="divider"></div>
                <div class="flex items-center justify-between flex-wrap gap10 wgp-pagination"
                    id="js-contacts-partial-target-pagination">
                    @include('admin.contacts.partials.pagination', ['contacts' => $contacts])
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @pageData([
        'adminContactsUrl' => route('admin.contacts'),
    ])
    @vite('resources/js/pages/admin/contacts/index.js')
@endpush
