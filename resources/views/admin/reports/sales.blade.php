@extends('layouts.admin')

@section('content')
    <div class="main-content-wrap">
        <div class="row mb-5">
            <div class="col-12">
                <x-admin.page-header title="Sales Charts" :crumbs="['Sales Charts' => null]" />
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
                                        
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-4">
                        <div class="panel-heading">
<div><h5 class="mb-0 text-dark fw-medium">Monthly Sales Report</h5>
                                <small class="text-muted">Comprehensive monthly earnings overview</small></div>
<div>
<div class="action-buttons">
                                    <x-admin.period-filter :action="route('admin.reports')" :months="$availableMonths" :weeks="$availableWeeks"
    :years="$yearRange" :month="$selectedMonth" :week="$selectedWeekId" :year="$selectedYear" />

                                    <form action="{{ route('admin.downloadPdf') }}" method="POST" id="monthlyPdfForm"
                                        class="d-inline" target="_blank">
                                        @csrf
                                        <input type="hidden" name="total_amount" value="{{ $TotalAmount }}">
                                        <input type="hidden" name="total_reserved_amount"
                                            value="{{ $TotalReservedAmount }}">
                                        <input type="hidden" name="total_picked_up_amount"
                                            value="{{ $TotalPickedUpAmount }}">
                                        <input type="hidden" name="total_canceled_amount"
                                            value="{{ $TotalCanceledAmount }}">
                                        <input type="hidden" name="total_amount_w" value="{{ $TotalAmountW }}">
                                        <input type="hidden" name="total_reserved_amount_w"
                                            value="{{ $TotalReservedAmountW }}">
                                        <input type="hidden" name="total_picked_up_amount_w"
                                            value="{{ $TotalPickedUpAmountW }}">
                                        <input type="hidden" name="total_canceled_amount_w"
                                            value="{{ $TotalCanceledAmountW }}">
                                        <input type="hidden" name="total_amount_d" value="{{ $TotalAmountD }}">
                                        <input type="hidden" name="total_reserved_amount_d"
                                            value="{{ $TotalReservedAmountD }}">
                                        <input type="hidden" name="total_picked_up_amount_d"
                                            value="{{ $TotalPickedUpAmountD }}">
                                        <input type="hidden" name="total_canceled_amount_d"
                                            value="{{ $TotalCanceledAmountD }}">
                                        <input type="hidden" name="selected_year" value="{{ $selectedYear }}">
                                        <input type="hidden" name="selected_month_name"
                                            value="{{ $selectedMonth->name }}">
                                        <input type="hidden" name="selected_week_id" value="{{ $selectedWeekId }}">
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
                            <div class="chart-container" id="monthly-chart-container" style="display: none;">
                                <div id="line-chart-8" class="chart-height"></div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-6 col-xl-3">
                                <div class="report-total">
                                    <span class="text-tiny">Total:</span>
                                    <h4>₱{{ number_format($TotalAmount, 2) }}</h4>
                                </div>
                            </div>
                            <div class="col-6 col-xl-3">
                                <div class="report-total">
                                    <span class="text-tiny">Reserved:</span>
                                    <h4>₱{{ number_format($TotalReservedAmount, 2) }}</h4>
                                </div>
                            </div>
                            <div class="col-6 col-xl-3">
                                <div class="report-total">
                                    <span class="text-tiny">Picked Up:</span>
                                    <h4>₱{{ number_format($TotalPickedUpAmount, 2) }}</h4>
                                </div>
                            </div>
                            <div class="col-6 col-xl-3">
                                <div class="report-total">
                                    <span class="text-tiny">Canceled:</span>
                                    <h4>₱{{ number_format($TotalCanceledAmount, 2) }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-4">
                        <h5 class="mb-0 text-dark fw-medium">Weekly Earnings</h5>
                        <small class="text-muted">Weekly performance breakdown</small>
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
                            <div class="chart-container" id="weekly-chart-container" style="display: none;">
                                <div id="line-chart-8-weekly" class="chart-height"></div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-6 col-xl-3">
                                <div class="report-total">
                                    <span class="text-tiny">Total:</span>
                                    <h4>₱{{ number_format($TotalAmountW, 2) }}</h4>
                                </div>
                            </div>
                            <div class="col-6 col-xl-3">
                                <div class="report-total">
                                    <span class="text-tiny">Reserved:</span>
                                    <h4>₱{{ number_format($TotalReservedAmountW, 2) }}</h4>
                                </div>
                            </div>
                            <div class="col-6 col-xl-3">
                                <div class="report-total">
                                    <span class="text-tiny">Picked Up:</span>
                                    <h4>₱{{ number_format($TotalPickedUpAmountW, 2) }}</h4>
                                </div>
                            </div>
                            <div class="col-6 col-xl-3">
                                <div class="report-total">
                                    <span class="text-tiny">Canceled:</span>
                                    <h4>₱{{ number_format($TotalCanceledAmountW, 2) }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-4">
                        <h5 class="mb-0 text-dark fw-medium">Daily Earnings</h5>
                        <small class="text-muted">Daily performance analysis</small>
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
                            <div class="chart-container" id="daily-chart-container" style="display: none;">
                                <div id="line-chart-8-daily" class="chart-height"></div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-6 col-xl-3">
                                <div class="report-total">
                                    <span class="text-tiny">Total:</span>
                                    <h4>₱{{ number_format($TotalAmountD, 2) }}</h4>
                                </div>
                            </div>
                            <div class="col-6 col-xl-3">
                                <div class="report-total">
                                    <span class="text-tiny">Reserved:</span>
                                    <h4>₱{{ number_format($TotalReservedAmountD, 2) }}</h4>
                                </div>
                            </div>
                            <div class="col-6 col-xl-3">
                                <div class="report-total">
                                    <span class="text-tiny">Picked Up:</span>
                                    <h4>₱{{ number_format($TotalPickedUpAmountD, 2) }}</h4>
                                </div>
                            </div>
                            <div class="col-6 col-xl-3">
                                <div class="report-total">
                                    <span class="text-tiny">Canceled:</span>
                                    <h4>₱{{ number_format($TotalCanceledAmountD, 2) }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/admin/reports/sales.css')
@endpush

@push('scripts')
    @pageData([
        'amountM' => array_map('floatval', explode(',', $AmountM ?? '')),
        'reservationAmountM' => array_map('floatval', explode(',', $ReservationAmountM ?? '')),
        'pickedUpAmountM' => array_map('floatval', explode(',', $PickedUpAmountM ?? '')),
        'canceledAmountM' => array_map('floatval', explode(',', $CanceledAmountM ?? '')),
        'amountW' => array_map('floatval', explode(',', $AmountW ?? '')),
        'reservationAmountW' => array_map('floatval', explode(',', $ReservationAmountW ?? '')),
        'pickedUpAmountW' => array_map('floatval', explode(',', $PickedUpAmountW ?? '')),
        'canceledAmountW' => array_map('floatval', explode(',', $CanceledAmountW ?? '')),
        'amountD' => array_map('floatval', explode(',', $AmountD ?? '')),
        'reservationAmountD' => array_map('floatval', explode(',', $ReservationAmountD ?? '')),
        'pickedUpAmountD' => array_map('floatval', explode(',', $PickedUpAmountD ?? '')),
        'canceledAmountD' => array_map('floatval', explode(',', $CanceledAmountD ?? '')),
        'selectedYear' => $selectedYear ?? null,
        'selectedMonthName' => $selectedMonth->name ?? null,
        'selectedWeekId' => $selectedWeekId ?? null,
    ])
    @vite('resources/js/pages/admin/reports/sales.js')
@endpush
