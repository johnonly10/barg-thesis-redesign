@extends('layouts.admin')

@section('content')

<div class="main-content-inner">
    <div class="main-content-wrap">
        <x-admin.page-header title="Facility Reports" :crumbs="['Facility Reports' => null]" />

        <div class="stat-grid" id="summary-cards">
            <x-stat-card label="Reservation transactions" value="0" icon="icon-shopping-bag" tone="primary" value-id="total-reservations" />
            <x-stat-card label="Amount reserved" value="₱0.00" icon="fas fa-wallet" tone="success" value-id="total-amount-reserved" />
            <x-stat-card label="Completed transactions" value="0" icon="icon-check-circle" tone="success" value-id="total-completed" />
            <x-stat-card label="Canceled reservations" value="0" icon="icon-x-circle" tone="danger" value-id="total-canceled" />
            <x-stat-card label="Pending reservations" value="0" icon="icon-clock" tone="warning" value-id="total-pending" />
            <x-stat-card label="Facilities reserved" value="0" icon="fas fa-building" tone="info" value-id="total-facilities-reserved" />
        </div>

        <div class="wg-box">
              <div class="action-buttons"><a href="{{ route('admin.facility.reports.downloadFacilityPdf') }}" class="btn btn-primary" id="downloadFacilityPdfBtn">
                            <i class="icon-download"></i> Download Facility PDF
                        </a></div>
            <div class="row mb-3">
                <div class="col-md-3">
                    <label for="filter" class="form-label">Report Type:</label>
                    <select id="filter" class="form-control">
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly" selected>Monthly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                </div>
                
                <!-- Daily Filters -->
                <div id="dailyFilters" class="filter-group col-md-9" style="display: none;">
                    <div class="row">
                        <div class="col-md-3">
                            <label for="dailyWeek" class="form-label">Week:</label>
                            <select id="dailyWeek" class="form-control">
                                <option value="">Select Week</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="dailyMonth" class="form-label">Month:</label>
                            <select id="dailyMonth" class="form-control">
                                <option value="">Select Month</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="dailyYear" class="form-label">Year:</label>
                            <select id="dailyYear" class="form-control">
                                <option value="">Select Year</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <!-- Weekly Filters -->
                <div id="weeklyFilters" class="filter-group col-md-9" style="display: none;">
                    <div class="row">
                        <div class="col-md-4">
                            <label for="weeklyMonth" class="form-label">Month:</label>
                            <select id="weeklyMonth" class="form-control">
                                <option value="">Select Month</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="weeklyYear" class="form-label">Year:</label>
                            <select id="weeklyYear" class="form-control">
                                <option value="">Select Year</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <!-- Monthly Filters -->
                <div id="monthlyFilters" class="filter-group col-md-9">
                    <div class="row">
                        <div class="col-md-4">
                            <label for="monthlyYear" class="form-label">Year:</label>
                            <select id="monthlyYear" class="form-control">
                                <option value="">Select Year</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <!-- Yearly Filters -->
                <div id="yearlyFilters" class="filter-group col-md-9" style="display: none;">
                    <!-- No additional filters for yearly -->
                </div>
            </div>

            <div id="revenueChart" style="min-height: 400px;"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @pageData([
        'adminFacilityReportsFilterOptionsUrl' => route("admin.facility.reports.filter-options"),
        'adminFacilityReportsDataUrl' => route('admin.facility.reports.data'),
        'adminFacilityReportsSummaryUrl' => route('admin.facility.reports.summary'),
        'adminFacilityReportsDownloadFacilityPdfUrl' => route('admin.facility.reports.downloadFacilityPdf'),
    ])
    @vite('resources/js/pages/admin/facilities/reports/facility.js')
@endpush
