@extends('layouts.admin')

@php
    $charts = [
        ['id' => 'departmentChart', 'title' => 'Reservations by College', 'icon' => 'fas fa-building', 'has' => !empty($department['series']), 'empty' => 'No reservation data available for colleges.'],
        ['id' => 'collegeChart', 'title' => 'Reservations by Courses', 'icon' => 'fas fa-graduation-cap', 'has' => !empty($college['series']), 'empty' => 'No reservation data available for courses.'],
        ['id' => 'roleChart', 'title' => 'User Reservation', 'icon' => 'fas fa-users', 'has' => !empty($role['series']), 'empty' => 'No reservation data available for user roles.'],
    ];
@endphp

@section('content')
    <x-admin.page-header title="Facilities Dashboard">
        @if (Auth::user()->utype === 'ADM')
            <a class="btn btn-outline-secondary" href="{{ route('admin.facilities.reservations') }}"><i class="icon-calendar"></i> Reservations</a>
            <a class="btn btn-primary" href="{{ route('admin.facility.create') }}"><i class="icon-plus"></i> Add Facility</a>
        @else
            <a class="btn btn-outline-secondary" href="{{ route('admin.facility-statement') }}"><i class="icon-bar-chart-2"></i> Sales Report</a>
        @endif
    </x-admin.page-header>

    <div class="stat-grid">
        <x-stat-card label="Total Reservations" :value="$dashboardData['total_reservations']" icon="fas fa-calendar-check" />
        <x-stat-card label="Total Revenue" :value="'₱' . number_format($dashboardData['total_revenue'], 2)" icon="fas fa-peso-sign" tone="success" />
        <x-stat-card label="Completed" :value="$dashboardData['completed_reservations']" icon="fas fa-check-circle" tone="success" />
        <x-stat-card label="Pending" :value="$dashboardData['pending_reservations']" icon="fas fa-clock" tone="warning" />
        <x-stat-card label="Canceled" :value="$dashboardData['canceled_reservations']" icon="fas fa-times-circle" tone="danger" />
        <x-stat-card label="Active Facilities" :value="$dashboardData['active_facilities']" icon="fas fa-home" tone="info" />
    </div>

    <h2 class="mb-3">Reservation Analytics</h2>
    <div class="analytics-grid">
        @foreach ($charts as $chart)
            <section class="wg-box">
                <div class="panel-heading">
                    <h2><i class="{{ $chart['icon'] }} me-2 text-primary" aria-hidden="true"></i>{{ $chart['title'] }}</h2>
                    @if ($chart['has'])
                        <button class="btn btn-sm btn-outline-primary" type="button" data-expand-chart="{{ $chart['id'] }}"
                            data-title="{{ $chart['title'] }}" aria-label="Show {{ $chart['title'] }} larger">
                            <i class="fas fa-expand"></i>
                        </button>
                    @endif
                </div>
                @if ($chart['has'])
                    <div id="{{ $chart['id'] }}"></div>
                @else
                    <x-empty-state title="No data yet" icon="icon-bar-chart-2" :text="$chart['empty']" />
                @endif
            </section>
        @endforeach
    </div>

    <section class="wg-box">
        <div class="panel-heading">
            <h2>Recent Reservations</h2>
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.facilities.reservations') }}">View all</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Facility</th>
                        <th>Type</th>
                        <th>Reservation Dates</th>
                        <th>Total Price</th>
                        <th>Status</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reservations as $payment)
                        @php
                            $facility = $payment->availability->facility ?? null;
                            $room = $payment->availability->facilityAttribute ?? null;
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $payment->user->name ?? '--' }}</strong>
                                @if (optional($payment->user)->utype === 'ADM')
                                    <span class="badge bg-secondary">Admin</span>
                                @endif
                                <div class="text-tiny">{{ $payment->user->email ?? '--' }}</div>
                            </td>
                            <td>
                                {{ $facility->name ?? '--' }}
                                @if ($facility && $room?->room_name)
                                    <div class="text-tiny">{{ $room->room_name }} (Capacity: {{ $room->capacity }})</div>
                                @endif
                            </td>
                            <td>{{ $facility ? Str::headline($facility->facility_type) : '--' }}</td>
                            <td><x-date-ranges :payment="$payment" /></td>
                            <td>₱{{ number_format($payment->total_price, 2) }}</td>
                            <td><x-status-badge :status="$payment->status" /></td>
                            <td>
                                <div class="list-icon-function">
                                    <a class="item" href="{{ route('admin.facilities.reservations.show', $payment->id) }}"
                                        title="View Details" aria-label="View details"><i class="icon-eye"></i></a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7"><x-empty-state title="No recent reservations found." icon="icon-calendar" /></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="modal fade" id="chartModal" tabindex="-1" aria-labelledby="chartModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="chartModalTitle"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="fullscreenChart"></div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/admin/facilities/dashboard.css')
@endpush

@push('scripts')
    @pageData([
        'charts' => [
            'departmentChart' => !empty($department['series']) ? ['series' => $department['series'], 'labels' => $department['labels']] : null,
            'collegeChart' => !empty($college['series']) ? ['series' => $college['series'], 'labels' => $college['labels']] : null,
            'roleChart' => !empty($role['series']) ? ['series' => $role['series'], 'labels' => $role['labels']] : null,
        ],
    ])
    @vite('resources/js/pages/admin/facilities/dashboard.js')
@endpush
