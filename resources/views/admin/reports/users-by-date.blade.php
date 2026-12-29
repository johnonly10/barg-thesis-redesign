@extends('layouts.admin')

@section('content')
    <div class="main-content-wrap">
        <div class="row mb-5">
            <div class="col-12">
                <x-admin.page-header title="User Input Analysis" :crumbs="['User Input Analysis' => null]" />
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom py-4">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h5 class="mb-0 text-dark fw-medium">Date Range Filter</h5>
                    </div>
                </div>
            </div>
            <div class="card-body p-4">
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
                                <button type="button" class="btn btn-secondary" onclick="resetDateFilter()">
                                    <i class="fas fa-times-circle me-1"></i>Clear
                                </button>
                                <button type="button" class="btn btn-secondary"
                                    onclick="downloadPDF()">
                                    <i class="fas fa-file-pdf me-1"></i>Print
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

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
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <form action="{{ route('admin.download-input-users') }}" method="POST" id="download-form" style="display: none;"
            target="_blank">
            @csrf
            <input type="hidden" name="start_date" id="download_start_date"
                value="{{ old('start_date', isset($startDate) ? $startDate->toDateString() : '') }}">
            <input type="hidden" name="end_date" id="download_end_date"
                value="{{ old('end_date', isset($endDate) ? $endDate->toDateString() : '') }}">
            <input type="hidden" name="chart_image" id="chart_image">
        </form>

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show mt-4" role="alert">
                <div class="d-flex">
                    <i class="fas fa-exclamation-circle me-2 mt-1"></i>
                    <div>
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (isset($chartData) && !empty($chartData['dates']))
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-bottom py-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0 text-dark fw-medium">User Input Report</h5>
                                <span class="badge bg-light text-dark">
                                    <i class="fas fa-calendar-alt me-1"></i>
                                    {{ \Carbon\Carbon::parse($startDate)->format('M d, Y') }} -
                                    {{ \Carbon\Carbon::parse($endDate)->format('M d, Y') }}
                                </span>
                            </div>
                        </div>

                        <div class="card-body">
                            <div id="user-chart" style="min-height: 400px;"></div>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-5 text-center">
                            <i class="fas fa-calendar-x fs-1 text-muted"></i>
                            <h5 class="mt-3 text-muted">No date range selected</h5>
                            <p class="text-muted">Please select a start and end date to view user input data.</p>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    @pageData([
        'chartDataEmptyChartData' => (bool) (isset($chartData) && !empty($chartData['dates'])),
        'chartDataTotalUsers' => $chartData['total_users'] ?? null,
        'chartDataDates' => $chartData['dates'] ?? null,
    ])
    @vite('resources/js/pages/admin/reports/users-by-date.js')
@endpush
