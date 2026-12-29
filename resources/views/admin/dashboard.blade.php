@extends('layouts.admin')

@php
    $isAdmin = Auth::user()->isAdmin();
    $peso = fn ($amount) => App\Support\Reports\ReportFormat::value($amount, 'money');
    $query = $range->preset === 'custom' ? ['range' => 'custom', 'from' => $range->dates()[0], 'to' => $range->dates()[1]] : ['range' => $range->preset];
    $report = fn (string $key) => route('admin.report-center.show', ['report' => $key] + $query);
    $growth = $revenue['growth'];
@endphp

@section('content')
    <x-admin.page-header title="Dashboard">
        @if ($isAdmin)
            <a class="btn btn-outline-secondary" href="{{ route('admin.stock.index', ['new' => 1]) }}"><i class="icon-package"></i> Update stock</a>
            <a class="btn btn-outline-secondary" href="{{ route('admin.facilities.calendar') }}"><i class="icon-calendar"></i> Calendar</a>
            <a class="btn btn-primary" href="{{ route('admin.product.add') }}"><i class="icon-plus"></i> Add product</a>
        @else
            <a class="btn btn-primary" href="{{ route('admin.report-center.index') }}"><i class="icon-file-text"></i> Reports</a>
        @endif
    </x-admin.page-header>

    <form class="filter-bar" method="GET" action="{{ route('admin.index') }}">
        <x-admin.range-filter :range="$range" />
        <div class="field-group">
            <label class="form-label" for="unit">Summary per</label>
            <select id="unit" name="unit" class="form-select">
                @foreach (['day' => 'Day', 'week' => 'Week', 'month' => 'Month', 'year' => 'Year'] as $value => $label)
                    <option value="{{ $value }}" @selected($unit === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-bar__buttons">
            <button class="btn btn-primary" type="submit">Apply</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.index') }}">Reset</a>
        </div>
    </form>

    @if ($revenue['unpaidClaims']->orders > 0)
        <div class="alert alert-warning" role="status">
            {{ number_format($revenue['unpaidClaims']->orders) }} claimed {{ Str::plural('order', $revenue['unpaidClaims']->orders) }} worth {{ $peso($revenue['unpaidClaims']->amount) }}
            {{ $revenue['unpaidClaims']->orders == 1 ? 'has' : 'have' }} no payment on record, so {{ $revenue['unpaidClaims']->orders == 1 ? 'it is' : 'they are' }} not counted as revenue.
            <a href="{{ route('admin.report-center.show', ['report' => 'payment-status'] + $query) }}">See the payment summary</a>
        </div>
    @endif

    <div class="stat-grid stat-grid--compact">
        <x-stat-card label="Total revenue" :value="$peso($revenue['total'])" icon="icon-dollar-sign" tone="success" :href="$report('monthly-revenue')"
            :note="$growth === null ? $range->label() : ($growth >= 0 ? 'Up ' : 'Down ') . number_format(abs($growth), 1) . '% from the period before'" />
        <x-stat-card label="Revenue this month" :value="$peso($revenue['month'])" icon="icon-trending-up" tone="success" :note="now()->format('F Y')" />
        <x-stat-card label="Product sales" :value="$peso($revenue['products'])" icon="icon-shopping-bag" :note="number_format($revenue['orders']) . ' paid ' . Str::plural('order', $revenue['orders'])" />
        <x-stat-card label="Facility rentals" :value="$peso($revenue['rentals'])" icon="icon-home" :note="number_format($revenue['reservations']) . ' completed'" />
        <x-stat-card label="Inventory value" :value="$peso($stock['value'])" icon="icon-layers" tone="info" :href="route('admin.report-center.show', 'valuation')" note="At the selling price" />
    </div>

    <div class="stat-grid stat-grid--compact">
        <x-stat-card label="Products" :value="number_format($counts['products'])" icon="icon-package" tone="neutral" :note="number_format($counts['categories']) . ' categories'" />
        <x-stat-card label="Low stock items" :value="number_format($stock['low'])" icon="icon-alert-triangle" tone="warning" :href="route('admin.report-center.show', 'low-stock')" />
        <x-stat-card label="Out of stock items" :value="number_format($stock['out'])" icon="icon-x-circle" tone="danger" :href="route('admin.report-center.show', 'out-of-stock')" />
        <x-stat-card label="Facilities" :value="number_format($counts['facilities'])" icon="icon-map-pin" tone="neutral" :note="$counts['maintenance'] ? $counts['maintenance'] . ' under maintenance' : 'All open'" />
    </div>

    <div class="stat-grid stat-grid--compact">
        <x-stat-card label="Pending reservations" :value="number_format($reservations['pending'])" icon="icon-clock" tone="warning" />
        <x-stat-card label="Approved reservations" :value="number_format($reservations['reserved'])" icon="icon-calendar" />
        <x-stat-card label="Completed reservations" :value="number_format($reservations['completed'])" icon="icon-check-circle" tone="success" />
        <x-stat-card label="Cancelled reservations" :value="number_format($reservations['canceled'])" icon="icon-slash" tone="danger" />
    </div>

    <div class="dashboard-grid">
        <x-admin.chart-panel title="Revenue" name="revenue" :report="$report(['day' => 'daily', 'week' => 'weekly', 'month' => 'monthly', 'year' => 'annual'][$unit] . '-revenue')"
            :hint="$range->label()" empty="No paid order or completed reservation in this period." />

        <section class="wg-box">
            <div class="panel-heading"><h2>Waiting for you</h2></div>
            @if ($isAdmin && $pending)
                <ul class="item-list">
                    @foreach ($pending as $action)
                        <li>
                            <span class="item-list__icon"><i class="{{ $action['icon'] }}" aria-hidden="true"></i></span>
                            <div class="item-list__body"><a href="{{ $action['url'] }}">{{ number_format($action['count']) }} {{ $action['text'] }}</a></div>
                        </li>
                    @endforeach
                </ul>
            @elseif ($pending)
                <ul class="item-list">
                    @foreach ($pending as $action)
                        <li>
                            <span class="item-list__icon"><i class="{{ $action['icon'] }}" aria-hidden="true"></i></span>
                            <div class="item-list__body"><strong>{{ number_format($action['count']) }} {{ $action['text'] }}</strong></div>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-empty-state title="All done" icon="icon-check-circle" text="Nothing is waiting for a decision." />
            @endif
        </section>
    </div>

    <div class="panel-grid">
        <x-admin.chart-panel title="Top selling products" name="sellers" hint="Pieces in paid orders" :report="$report('best-selling')" empty="No paid order was claimed in this period." />
        <x-admin.chart-panel title="Inventory by category" name="inventory" hint="Value at the selling price, today" :report="route('admin.report-center.show', 'valuation')" empty="There is no stock with a price." />
        <x-admin.chart-panel title="Reservations" name="reservations" hint="By the day they were made" :report="$report('reservation-history')" />
        <x-admin.chart-panel title="Reservation status" name="statuses" hint="Reservations made in this period" :report="$report('reservations')" />
        <x-admin.chart-panel title="Most reserved facilities" name="facilities" hint="Without cancelled reservations" :report="$report('most-reserved')" />

        <section class="wg-box">
            <div class="panel-heading">
                <h2>Stock that needs attention</h2>
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.report-center.show', 'low-stock') }}">Report</a>
            </div>
            @if ($attention->isNotEmpty())
                <ul class="item-list">
                    @foreach ($attention as $item)
                        <li>
                            <div class="item-list__body">
                                @if ($isAdmin)
                                    <a href="{{ route('admin.products.show', $item['product_id']) }}">{{ $item['name'] }}</a>
                                @else
                                    <strong>{{ $item['name'] }}</strong>
                                @endif
                                <small>{{ $item['variant'] ?? $item['category'] }}</small>
                            </div>
                            <span class="badge bg-{{ $item['level'] === 'outofstock' ? 'danger' : 'warning' }}">{{ $item['level'] === 'outofstock' ? 'Out of stock' : 'Low stock' }}</span>
                            <span class="item-list__end">{{ number_format($item['quantity']) }}<small>of {{ number_format($item['reorder']) }}</small></span>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-empty-state title="Stock is fine" icon="icon-check-circle" text="Every item is above its reorder level." />
            @endif
        </section>
    </div>

    <section class="wg-box mb-4">
        <div class="panel-heading">
            <div>
                <h2 id="chart-title">Order value by status</h2>
                <p class="panel-heading__hint">All orders by the day they were placed. This is not revenue.</p>
            </div>
            <div class="chart-controls" id="filter-controls">
                <span id="loading-spinner" class="spinner-border spinner-border-sm" role="status" hidden>
                    <span class="visually-hidden">Loading…</span>
                </span>
                <select id="view-select" class="form-select" aria-label="Period">
                    <option value="monthly">Monthly</option>
                    <option value="weekly">Weekly</option>
                    <option value="daily">Daily</option>
                </select>
                <select id="year-select" class="form-select" aria-label="Year">
                    @foreach ($yearRange as $year)
                        <option value="{{ $year }}" @selected($year == date('Y'))>{{ $year }}</option>
                    @endforeach
                </select>
                <select id="month-select" class="form-select" aria-label="Month" hidden></select>
                <select id="week-select" class="form-select" aria-label="Week" hidden></select>
            </div>
        </div>

        <div class="chart-totals">
            @foreach (['total' => 'All orders', 'reserved' => 'Reserved', 'pickedup' => 'Claimed', 'canceled' => 'Cancelled'] as $id => $label)
                <div>
                    <div class="block-legend">
                        <span class="dot t{{ $loop->iteration }}"></span>
                        <span class="text-tiny">{{ $label }}</span>
                    </div>
                    <p class="h4" id="{{ $id }}-amount">₱0</p>
                </div>
            @endforeach
        </div>
        <div id="dashboard-chart"></div>
    </section>

    <div class="panel-grid">
        <section class="wg-box">
            <div class="panel-heading">
                <h2>Recent orders</h2>
                <a class="btn btn-sm btn-outline-secondary" href="{{ $isAdmin ? route('admin.orders') : route('admin.report-statements') }}">View all</a>
            </div>
            <ul class="item-list">
                @forelse ($orders as $order)
                    <li>
                        <div class="item-list__body">
                            <a href="{{ route('admin.order.details', ['order_id' => $order->id]) }}">{{ $order->user->name ?? 'Deleted user' }}</a>
                            <small>#{{ $order->id }} · {{ number_format($order->pieces) }} {{ Str::plural('piece', $order->pieces) }} · {{ $order->created_at->diffForHumans() }}</small>
                        </div>
                        <x-status-badge :status="$order->status" />
                        <span class="item-list__end">{{ $peso($order->total) }}<small>{{ $order->transaction?->status === 'paid' ? 'Paid' : 'Not paid' }}</small></span>
                    </li>
                @empty
                    <li><p class="note-text">No order has been placed yet.</p></li>
                @endforelse
            </ul>
        </section>

        <section class="wg-box">
            <div class="panel-heading">
                <h2>Recent reservations</h2>
                <a class="btn btn-sm btn-outline-secondary" href="{{ $isAdmin ? route('admin.facilities.reservations') : route('admin.facility-statement') }}">View all</a>
            </div>
            <ul class="item-list">
                @forelse ($latestReservations as $payment)
                    <li>
                        <div class="item-list__body">
                            <a href="{{ route('admin.facilities.reservations.show', $payment->id) }}">{{ $payment->user->name ?? 'Deleted user' }}</a>
                            <small>{{ $payment->availability->facility->name ?? 'Deleted facility' }} · {{ $payment->stay }}</small>
                        </div>
                        <x-status-badge :status="$payment->status" />
                        <span class="item-list__end">{{ $peso($payment->total_price) }}</span>
                    </li>
                @empty
                    <li><p class="note-text">No reservation has been made yet.</p></li>
                @endforelse
            </ul>
        </section>

        <section class="wg-box panel-grid__wide">
            <div class="panel-heading">
                <h2>Activity</h2>
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.report-center.show', 'stock-history') }}">Stock history</a>
            </div>
            <ul class="item-list">
                @forelse ($activity as $entry)
                    <li>
                        <span class="item-list__icon"><i class="{{ $entry['icon'] }}" aria-hidden="true"></i></span>
                        <div class="item-list__body">
                            @if ($entry['url'] && $isAdmin)
                                <a href="{{ $entry['url'] }}">{{ $entry['title'] }}</a>
                            @else
                                <strong>{{ $entry['title'] }}</strong>
                            @endif
                            <small>{{ $entry['text'] }}</small>
                        </div>
                        <span class="item-list__end">{{ $entry['by'] }}<small>{{ $entry['at']->diffForHumans() }}</small></span>
                    </li>
                @empty
                    <li><p class="note-text">Changes of orders, reservations and stock will be listed here.</p></li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/admin/dashboard.css')
@endpush

@push('scripts')
    @pageData([
        'charts' => [
            'revenue' => ['type' => 'stacked', 'format' => 'money', 'labels' => $charts['revenue']['labels'], 'series' => [
                ['name' => 'Product sales', 'data' => $charts['revenue']['products']],
                ['name' => 'Facility rentals', 'data' => $charts['revenue']['rentals']],
            ]],
            'sellers' => ['type' => 'ranking', 'labels' => $charts['sellers']['labels'], 'series' => [['name' => 'Pieces', 'data' => $charts['sellers']['units']]]],
            'inventory' => ['type' => 'ranking', 'format' => 'money', 'labels' => $charts['inventory']['labels'], 'series' => [['name' => 'Value', 'data' => $charts['inventory']['values']]]],
            'reservations' => ['type' => 'stacked', 'labels' => $charts['reservations']['labels'], 'series' => [
                ['name' => 'Reservations', 'data' => $charts['reservations']['kept']],
                ['name' => 'Cancelled', 'data' => $charts['reservations']['canceled']],
            ]],
            'statuses' => ['type' => 'states', 'labels' => $charts['statuses']['labels'], 'colors' => ['#f2a600', '#257de0', '#008a17', '#ec4647'], 'series' => [['name' => 'Reservations', 'data' => $charts['statuses']['values']]]],
            'facilities' => ['type' => 'ranking', 'labels' => $charts['facilities']['labels'], 'series' => [['name' => 'Reservations', 'data' => $charts['facilities']['values']]]],
        ],
    ])
    @vite('resources/js/pages/admin/dashboard.js')
@endpush
