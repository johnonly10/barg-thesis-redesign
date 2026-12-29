@extends('layouts.admin')

@section('content')
    <div class="main-content-wrap">
        <!-- Page Header -->
        <div class="row mb-5">
            <div class="col-12">
                <x-admin.page-header title="User Analytics" :crumbs="['User Analytics' => null]" />
            </div>
        </div>

        <!-- Stats Cards -->
        {{-- <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted text-uppercase mb-2 small">Total Users</h6>
                            <h4 class="mb-0">{{ number_format($totalUsers ?? 0) }}</h4>
                        </div>
                        <div class="text-primary">
                            <i class="fas fa-users fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted text-uppercase mb-2 small">New This Month</h6>
                            <h4 class="mb-0">{{ number_format($newUsersThisMonth ?? 0) }}</h4>
                        </div>
                        <div class="text-success">
                            <i class="fas fa-user-plus fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted text-uppercase mb-2 small">Active Users</h6>
                            <h4 class="mb-0">{{ number_format($activeUsers ?? 0) }}</h4>
                        </div>
                        <div class="text-info">
                            <i class="fas fa-user-check fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted text-uppercase mb-2 small">Growth Rate</h6>
                            <h4 class="mb-0">{{ number_format($growthRate ?? 0, 1) }}%</h4>
                        </div>
                        <div class="text-warning">
                            <i class="fas fa-chart-line fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div> --}}

        <!-- Date Range Filter -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h5 class="card-title mb-3 text-dark fw-medium">Date Range Filter</h5>
                        <form action="{{ route('admin.generate-input-users') }}" method="POST" id="user-form">
                            @csrf
                            <div class="row g-3 align-items-end">
                                <div class="col-md-4">
                                    <label for="start_date" class="form-label small text-muted">Start Date</label>
                                    <input type="date" name="start_date" id="start_date"
                                        class="form-control form-control-lg border-light-subtle"
                                        value="{{ old('start_date', isset($startDate) ? $startDate->toDateString() : '') }}"
                                        required>
                                </div>
                                <div class="col-md-4">
                                    <label for="end_date" class="form-label small text-muted">End Date</label>
                                    <input type="date" name="end_date" id="end_date"
                                        class="form-control form-control-lg border-light-subtle"
                                        value="{{ old('end_date', isset($endDate) ? $endDate->toDateString() : '') }}">
                                </div>
                                <div class="col-md-4">
                                    <div class="action-buttons">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-filter me-1"></i>Filter
                                        </button>
                                        <button type="button" class="btn btn-secondary"
                                            onclick="resetDateFilter()">
                                            <i class="fas fa-times-circle me-1"></i>Clear
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Monthly Report -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-4">
                        <div class="panel-heading">
<div><h5 class="mb-0 text-dark fw-medium">Monthly Registration Report</h5>
                                <small class="text-muted">Comprehensive monthly user registration overview</small></div>
<div>
<div class="action-buttons">
                                    <x-admin.period-filter :action="route('admin.report-user')" :months="$availableMonths" :weeks="$availableWeeks"
    :years="$yearRange" :month="$selectedMonth" :week="$selectedWeekId" :year="$selectedYear" />

                                    <form action="{{ route('admin.report-user.pdf') }}" method="POST" id="pdfForm"
                                        class="d-inline" target="_blank">
                                        @csrf
                                        <input type="hidden" name="monthlyChartImage">
                                        <input type="hidden" name="weeklyChartImage">
                                        <input type="hidden" name="dailyChartImage">
                                        <input type="hidden" name="selectedMonth" value="{{ $selectedMonth }}">
                                        <input type="hidden" name="selectedYear" value="{{ $selectedYear }}">
                                        <input type="hidden" name="userRegistrationsByMonth"
                                            value="{{ $userRegistrationsByMonth }}">
                                        <input type="hidden" name="weeklyChartData" value="{{ $weeklyChartData }}">
                                        <input type="hidden" name="dailyChartData" value="{{ $dailyChartData }}">
                                        <input type="hidden" name="week" value="{{ $selectedWeekId }}">
                                        <button type="submit" class="btn btn-secondary">
                                            <i class="fas fa-file-pdf me-1"></i>Print
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        <div class="mb-4">
                            <div id="loading-monthly" class="text-center py-0">
                                <div class="spinner-border text-secondary" role="status"
                                    style="width: 2rem; height: 2rem;">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                                <p class="mt-3 text-muted">Loading monthly data...</p>
                            </div>
                            <div class="chart-container" id="monthly-chart-container">
                                <div id="user-registration-chart-monthly" class="chart-height"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Weekly Report -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-4">
                        <h5 class="mb-0 text-dark fw-medium">Weekly Registration Analysis</h5>
                        <small class="text-muted">Weekly user registration breakdown for
                            {{ \Carbon\Carbon::createFromFormat('m', $selectedMonth)->format('F') }}</small>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-4">
                            <div id="loading-weekly" class="text-center py-0">
                                <div class="spinner-border text-secondary" role="status"
                                    style="width: 2rem; height: 2rem;">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                                <p class="mt-3 text-muted">Loading weekly data...</p>
                            </div>
                            <div class="chart-container" id="weekly-chart-container">
                                <div id="user-registration-chart-weekly" class="chart-height"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Daily Report -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-4">
                        <h5 class="mb-0 text-dark fw-medium">Daily Registration Patterns</h5>
                        <small class="text-muted">Daily user registration analysis for Week {{ $selectedWeekId }}</small>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-4">
                            <div id="loading-daily" class="text-center py-0">
                                <div class="spinner-border text-secondary" role="status"
                                    style="width: 2rem; height: 2rem;">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                                <p class="mt-3 text-muted">Loading daily data...</p>
                            </div>
                            <div class="chart-container" id="daily-chart-container">
                                <div id="user-registration-chart-daily" class="chart-height"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Users Table -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 text-dark fw-medium fs-3">Recent Registrations</h5>
                            
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 fs-4">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">USER</th>
                                        <th>EMAIL</th>
                                        <th>REGISTRATION DATE</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($recentUsers as $user)
                                        <tr>
                                            <td class="ps-4">
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-circle bg-primary text-white me-2 fs-4">
                                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                                    </div>
                                                    <div>
                                                        <div class="fw-medium fs-4">{{ $user->name }}</div>
                                                        <small class="text-muted fs-5">ID: #{{ $user->id }}</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>{{ $user->email }}</td>
                                            <td>{{ $user->created_at->format('M d, Y') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>


    </div>

    <!-- Loading Overlay -->
    <div class="position-fixed top-0 start-0 w-100 h-100 d-none" id="loadingOverlay"
        style="background: rgba(255,255,255,0.8); z-index: 1050;">
        <div class="position-absolute top-50 start-50 translate-middle text-center">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <div class="mt-2">Loading data...</div>
        </div>
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/admin/reports/users.css')
@endpush

@push('scripts')
    @pageData([
        'userRegistrationsByMonth' => array_map('floatval', explode(',', $userRegistrationsByMonth ?? '')),
        'weeklyChartData' => array_map('floatval', explode(',', $weeklyChartData ?? '')),
        'dailyChartData' => array_map('floatval', explode(',', $dailyChartData ?? '')),
        'selectedYear' => $selectedYear ?? null,
        'createFromFormatMSelectedMonth' => \Carbon\Carbon::createFromFormat('m', $selectedMonth)->format('F'),
        'selectedWeekId' => $selectedWeekId ?? null,
    ])
    @vite('resources/js/pages/admin/reports/users.js')
@endpush
