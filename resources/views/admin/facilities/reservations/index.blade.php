@extends('layouts.admin')

@section('content')
    @vite('resources/css/pages/admin/facilities/reservations/index.css')

    <x-loading-overlay />

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Facility Reservations" :crumbs="['Facility Reservations' => null]">
                <a class="btn btn-outline-secondary" href="{{ route('admin.report-center.show', 'reservations') }}"><i class="icon-file-text"></i> Report</a>
                <a class="btn btn-primary" href="{{ route('admin.facilities.calendar') }}"><i class="icon-calendar"></i> Calendar</a>
            </x-admin.page-header>

            <div class="wg-box">
                <x-admin.list-filters search-id="facility-search" placeholder="Search reservations...">
                    <div class="col-md-6 col-lg-3">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Date From</label>
                            <input type="date" name="date_from" id="date_from"
                                class="filter-input form-control form-control-lg"
                                value="{{ request('date_from') }}">
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Date To</label>
                            <input type="date" name="date_to" id="date_to"
                                class="filter-input form-control form-control-lg"
                                value="{{ request('date_to') }}">
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Facility</label>
                            <select name="facility" id="facility" class="filter-select form-select">
                                <option value="">All Facilities</option>
                                @if (isset($facilities))
                                    @foreach ($facilities as $facility)
                                        <option value="{{ $facility->id }}"
                                            {{ request('facility') == $facility->id ? 'selected' : '' }}>
                                            {{ $facility->name }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-3 mb-5">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Sort By</label>
                            <select name="sort_by" id="sort_by" class="filter-select form-select">
                                <option value="newest"
                                    {{ request('sort_by', 'newest') == 'newest' ? 'selected' : '' }}>
                                    Newest First</option>
                                <option value="oldest" {{ request('sort_by') == 'oldest' ? 'selected' : '' }}>
                                    Oldest First</option>
                                <option value="price_high"
                                    {{ request('sort_by') == 'price_high' ? 'selected' : '' }}>
                                    Price: High to Low</option>
                                <option value="price_low"
                                    {{ request('sort_by') == 'price_low' ? 'selected' : '' }}>Price:
                                    Low to High</option>
                            </select>
                        </div>
                    </div>
                </x-admin.list-filters>

                <div class="d-flex align-items-center justify-content-start gap-3 mb-4 px-1 flex-wrap"
                    id="order-status-container" role="group" aria-label="Filter by status">
                    <button type="button" class="status-filter-btn text-info {{ !request('order_status') ? 'active' : '' }}"
                        data-status="">
                        All Reservations:
                        {{ $totals['pending'] + $totals['reserved'] + $totals['completed'] + $totals['canceled'] }}
                    </button>

                    <button type="button" class="status-filter-btn text-warning {{ request('status') == 'pending' ? 'active' : '' }}"
                        data-status="pending">
                        Pending: {{ $totals['pending'] }}
                    </button>

                    <button type="button" class="status-filter-btn text-primary {{ request('status') == 'reserved' ? 'active' : '' }}"
                        data-status="reserved">
                        Reserved: {{ $totals['reserved'] }}
                    </button>

                    <button type="button" class="status-filter-btn text-success {{ request('status') == 'completed' ? 'active' : '' }}"
                        data-status="completed">
                        Completed: {{ $totals['completed'] }}
                    </button>

                    <button type="button" class="status-filter-btn text-danger {{ request('status') == 'canceled' ? 'active' : '' }}"
                        data-status="canceled">
                        Canceled: {{ $totals['canceled'] }}
                    </button>
                </div>
                <div class="wg-table table-all-user table-responsive">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center align-middle" scope="col" style="width: 25%">Facility</th>
                                    <th class="text-center align-middle" scope="col" style="width: 30%">Dates (From -
                                        To)</th>
                                    <th class="text-center align-middle" scope="col" style="width: 15%">User</th>
                                    <th class="text-center align-middle" scope="col" style="width: 15%">Price</th>
                                </tr>
                            </thead>

                            <tbody id="js-reservations-partial-target">
                                @include('admin.facilities.reservations.partials.table', ['reservations' => $reservations])
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="divider"></div>

                <div class="d-flex justify-content-end">
                    <div class="legend d-flex align-items-center gap-3 small text-body-secondary" aria-label="Legend">
                        <span class="d-inline-flex align-items-center gap-3">
                            <div title="Yellow - Pending" class="d-flex items-center gap-2">
                                <div class="box bg-warning"></div>
                                <p>Pending</p>
                            </div>
                            <div title="Yellow - Reserved" class="d-flex items-center gap-2">
                                <div class="box bg-primary"></div>
                                <p>Reserved</p>
                            </div>
                            <div title="Green - Completed" class="d-flex items-center gap-2">
                                <div class="box bg-success"></div>
                                <p>Completed</p>
                            </div>
                            <div title="Red - Canceled" class="d-flex items-center gap-2">
                                <div class="box bg-danger"></div>
                                <p>Canceled</p>
                            </div>
                        </span>
                    </div>
                </div>

                <div class="flex items-center justify-between flex-wrap gap10 wgp-pagination"
                    id="js-reservations-partial-target-pagination">
                    @include('admin.facilities.reservations.partials.pagination', ['reservations' => $reservations])
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    @pageData([
        'adminFacilitiesReservationsUrl' => route('admin.facilities.reservations'),
        'csrfToken' => csrf_token(),
    ])
    @vite('resources/js/pages/admin/facilities/reservations/index.js')
@endpush
