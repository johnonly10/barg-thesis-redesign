@extends('layouts.admin')

@section('content')
    @vite('resources/css/pages/admin/orders/index.css')

    <x-loading-overlay />

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Orders" :crumbs="['Orders' => null]" />

            <div class="wg-box">
                <x-admin.list-filters search-id="order-search" placeholder="Search by customer, product, or transaction status...">
                    <!-- Transaction Status -->
                    <div class="col-md-6 col-lg-4">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Transaction Status</label>
                            <select name="transaction_status" id="transaction_status"
                                class="filter-select form-select">
                                <option value="">All Transactions</option>
                                <option value="paid"
                                    {{ request('transaction_status') == 'paid' ? 'selected' : '' }}>Paid
                                </option>
                                <option value="unpaid"
                                    {{ request('transaction_status') == 'unpaid' ? 'selected' : '' }}>Unpaid
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Time Slot -->
                    <div class="col-md-6 col-lg-4">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Time Slot</label>
                            <select name="time_slot_range" id="time_slot_range"
                                class="filter-select form-select">
                                <option value="">Select Time Slot</option>
                                @foreach ($timeSlots as $slot)
                                    <option value="{{ $slot }}"
                                        {{ request('time_slot_range') == $slot ? 'selected' : '' }}>
                                        {{ $slot }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Sort By -->
                    <div class="col-md-6 col-lg-4">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Sort By</label>
                            <select name="sort_by" id="sort_by" class="filter-select form-select">
                                <option value="newest"
                                    {{ request('sort_by', 'newest') == 'newest' ? 'selected' : '' }}>Newest
                                    First</option>
                                <option value="oldest" {{ request('sort_by') == 'oldest' ? 'selected' : '' }}>
                                    Oldest First</option>
                                <option value="amount_high"
                                    {{ request('sort_by') == 'amount_high' ? 'selected' : '' }}>Amount: High to
                                    Low</option>
                                <option value="amount_low"
                                    {{ request('sort_by') == 'amount_low' ? 'selected' : '' }}>Amount: Low to
                                    High</option>
                                <option value="reservation_date"
                                    {{ request('sort_by') == 'reservation_date' ? 'selected' : '' }}>
                                    Reservation Date</option>
                            </select>
                        </div>
                    </div>
                </x-admin.list-filters>

                <!-- Order Status Filter Container -->
                <div class="d-flex align-items-center justify-content-start gap-3 mb-4 px-1 flex-wrap"
                    id="order-status-container" role="group" aria-label="Filter by status">
                    <button type="button" class="status-filter-btn text-primary {{ !request('order_status') ? 'active' : '' }}"
                        data-status="">
                        All Orders Reservation: {{ $totals['reserved'] + $totals['pickedup'] + $totals['canceled'] }}
                    </button>

                    <button type="button" class="status-filter-btn text-warning {{ request('order_status') == 'reserved' ? 'active' : '' }}"
                        data-status="reserved">
                        Reserved: {{ $totals['reserved'] }}
                    </button>

                    <button type="button" class="status-filter-btn text-success {{ request('order_status') == 'pickedup' ? 'active' : '' }}"
                        data-status="pickedup">
                        Picked Up: {{ $totals['pickedup'] }}
                    </button>

                    <button type="button" class="status-filter-btn text-danger {{ request('order_status') == 'canceled' ? 'active' : '' }}"
                        data-status="canceled">
                        Canceled: {{ $totals['canceled'] }}
                    </button>
                </div>

                <!-- Orders Table -->
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th class="text-center">Customer</th>
                                <th class="text-center">Reservation Schedule</th>
                                <th class="text-center">Total Quantity</th>
                                <th class="text-center">No. of Items</th>
                                <th class="text-center">Total Amount</th>
                                {{-- <th class="text-center">Order Date</th> --}}
                            </tr>
                        </thead>
                        <tbody id="js-orders-partial-target">
                            @include('admin.orders.partials.table', ['orders' => $orders])
                        </tbody>
                    </table>
                </div>

                <div class="divider"></div>

                <div class="d-flex justify-content-end">
                    <div class="legend d-flex align-items-center gap-3 small text-body-secondary" aria-label="Legend">
                        <span class="d-inline-flex align-items-center gap-3">
                            <div title="Yellow - Reserved" class="d-flex items-center gap-2 cursor-pointer">
                                <div class="box bg-warning"></div>
                                <p>Reserved</p>
                            </div>

                            <div title="Green - Pickedup" class="d-flex items-center gap-2 cursor-pointer">
                                <div class="box bg-success"></div>
                                <p>Picked up</p>
                            </div>
                            <div title="Red - Canceled" class="d-flex items-center gap-2 cursor-pointer">
                                <div class="box bg-danger"></div>
                                <p>Canceled</p>
                            </div>
                        </span>
                    </div>
                </div>
                <div class="flex items-center justify-between flex-wrap gap10 wgp-pagination"
                    id="js-orders-partial-target-pagination">
                    @include('admin.orders.partials.pagination', ['orders' => $orders])
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @pageData([
        'adminOrdersUrl' => route('admin.orders'),
    ])
    @vite('resources/js/pages/admin/orders/index.js')
@endpush
