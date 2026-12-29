@php
    $startDate = $startDate ?? null;
    $endDate = $endDate ?? null;
    $selectedMonth = $selectedMonth ?? ($availableMonths->first() ?? null);
    $selectedYear = $selectedYear ?? date('Y');
    $selectedWeekId = $selectedWeekId ?? 1;

    if (isset($chartData) && $chartData !== null) {
        $totalSales =
            $chartData['reserved_sales_total'] +
            $chartData['pickedup_sales_total'] +
            $chartData['canceled_sales_total'];
    } else {
        $totalSales = 0;
        $chartData = [
            'reserved_sales_total' => 0,
            'pickedup_sales_total' => 0,
            'canceled_sales_total' => 0,
            'dates' => [],
            'total_sales' => [],
            'reserved_sales' => [],
            'pickedup_sales' => [],
            'canceled_sales' => [],
            'total_orders' => 0,
        ];
    }
@endphp

@extends('layouts.admin')

@section('content')
    <div class="main-content-wrap">
        <div class="row mb-5">
            <div class="col-12">
                <x-admin.page-header title="Sales Report" :crumbs="['Sales Report' => null]" />
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h5 class="card-title mb-3 text-dark fw-medium">Date Range Filter</h5>
                        <form action="{{ route('admin.generate-input-sales') }}" method="POST" id="sales-form">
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
                                        <button type="button" class="btn btn-secondary"
                                            id="pdf-export-btn">
                                            <i class="fas fa-file-pdf me-1"></i>Print
                                        </button>

                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-header bg-white border-bottom py-4">
            <div class="panel-heading">
<div><h5 class="mb-0 text-dark fw-medium">Monthly Sales Report</h5>
                    <small class="text-muted">Comprehensive monthly earnings overview</small></div>
<div>
<div class="action-buttons">
                        <x-admin.period-filter :action="route('admin.reports')" :months="$availableMonths" :weeks="$availableWeeks"
    :years="$yearRange" :month="$selectedMonth" :week="$selectedWeekId" :year="$selectedYear" />


                    </div>
                </div>



            </div>
        </div>

        @if ($errors->any())
            <div class="row mb-4">
                <div class="col-12">
                    <div class="alert alert-danger alert-dismissible fade show">
                        <div class="d-flex">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <ul class="list-unstyled mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                </div>
            </div>
        @endif

        @isset($chartData)
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-bottom py-4">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <h5 class="mb-0 text-dark fw-medium">Sales Report</h5>
                                    <small class="text-muted">
                                        @if ($startDate && $endDate)
                                            {{ \Carbon\Carbon::parse($startDate)->format('M d, Y') }} -
                                            {{ \Carbon\Carbon::parse($endDate)->format('M d, Y') }}
                                        @else
                                            No date range selected
                                        @endif
                                    </small>
                                </div>
                                <div class="col-md-6 text-end">
                                    <form action="{{ route('admin.download-input-sales') }}" method="POST" id="download-form"
                                        style="display: none;">
                                        @csrf
                                        <input type="hidden" name="start_date"
                                            value="{{ $startDate ? $startDate->toDateString() : '' }}">
                                        <input type="hidden" name="end_date"
                                            value="{{ $endDate ? $endDate->toDateString() : '' }}">
                                        <input type="hidden" name="chart_image" id="chart_image">
                                        <input type="hidden" name="total_sales" value="{{ $totalSales }}">
                                        <input type="hidden" name="reserved_sales"
                                            value="{{ $chartData['reserved_sales_total'] }}">
                                        <input type="hidden" name="pickedup_sales"
                                            value="{{ $chartData['pickedup_sales_total'] }}">
                                        <input type="hidden" name="canceled_sales"
                                            value="{{ $chartData['canceled_sales_total'] }}">
                                    </form>
                                </div>
                            </div>
                        </div>

                        @if ($startDate && $endDate)
                            <div id="sales-chart" style="min-height: 400px;"></div>
                            <div class="card-body p-4">
                                <!-- Your existing card body content -->
                            </div>
                        @else
                            <div class="card-body p-5 text-center">
                                <i class="fas fa-calendar-times fs-1 text-muted"></i>
                                <h5 class="mt-3 text-muted">No date range selected</h5>
                                <p class="text-muted">Please select a start and end date to view sales data.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endisset
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/admin/reports/sales-by-date.css')
@endpush

@push('scripts')
    @if (isset($chartData))
    @pageData([
        'chartDataTotalSales' => $chartData['total_sales'] ?? null,
        'chartDataReservedSales' => $chartData['reserved_sales'] ?? null,
        'chartDataPickedupSales' => $chartData['pickedup_sales'] ?? null,
        'chartDataCanceledSales' => $chartData['canceled_sales'] ?? null,
        'chartDataDates' => $chartData['dates'] ?? null,
    ])
    @vite('resources/js/pages/admin/reports/sales-by-date.js')
    @endif
@endpush
