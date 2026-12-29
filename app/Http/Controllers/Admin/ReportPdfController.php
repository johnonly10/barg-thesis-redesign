<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BillingReportRequest;
use App\Http\Requests\Admin\DateRangeReportRequest;
use App\Http\Requests\Admin\InventoryReportRequest;
use App\Http\Requests\Admin\ProductListReportRequest;
use App\Models\Facility;
use App\Services\Admin\Reports\BillingReportService;
use App\Services\Admin\Reports\FacilityReportService;
use App\Services\Admin\Reports\PrintedReportService;
use App\Services\Admin\Reports\ProductReportService;
use App\Services\Admin\Reports\ReportPeriodService;
use App\Services\Admin\Reports\ReportPrinter;
use App\Services\Admin\Reports\SalesReportService;
use App\Services\Admin\Reports\UserReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * PDF downloads of the classic report pages.
 */
class ReportPdfController extends Controller
{
    public function __construct(private PrintedReportService $documents, private ReportPrinter $printer) {}

    /**
     * Totals of the year, month and week that are chosen on the sales report. They are read from the
     * orders again, so that the printed amounts never depend on what the browser sends.
     */
    public function sales(Request $request, SalesReportService $sales, ReportPeriodService $periods)
    {
        $year = (int) $request->input('selected_year') ?: now()->year;
        $month = $periods->months()->firstWhere('name', $request->input('selected_month_name')) ?? $periods->month(now()->month);
        $week = (int) $request->input('selected_week_id');
        $weeks = $periods->weekRanges($year, $month->id);
        $week = isset($weeks[$week]) ? $week : 1;

        return $this->printer->stream($this->documents->sales([
            "Year $year" => $sales->yearSummary($year),
            "{$month->name} $year" => $sales->rangeSummary($periods->monthRange($year, $month->id)),
            "Week $week of {$month->name}" => $sales->rangeSummary($weeks[$week]),
        ]), 'sales_report.pdf');
    }

    public function salesByDate(DateRangeReportRequest $request, SalesReportService $sales)
    {
        $range = $request->range();

        return $this->printer->stream($this->documents->salesByDate($sales->salesByDate($range), ...$range), 'sales-report.pdf');
    }

    public function users(Request $request, UserReportService $users)
    {
        $year = (int) ($request->input('selectedYear') ?? now()->year);
        $month = (int) ($request->input('selectedMonth') ?? now()->month);
        $registrations = $users->registrations($year, $month, $request->input('week', 1));

        return $this->printer->stream(
            $this->documents->users($registrations, $users->recent(10), $year, $month, $registrations['selectedWeekId']),
            "user_report_{$year}_{$month}.pdf"
        );
    }

    public function usersByDate(DateRangeReportRequest $request, UserReportService $users)
    {
        $range = $request->range();

        return $this->printer->stream($this->documents->usersByDate($users->registrationsByDate($range), ...$range), 'user-report.pdf');
    }

    public function products(ProductReportService $products)
    {
        return $this->printer->stream($this->documents->popularity($products->popularity()), 'product-report.pdf');
    }

    public function productList(ProductListReportRequest $request, ProductReportService $products)
    {
        $category = $request->input('category');

        return $this->printer->stream($this->documents->productList(
            $products->listing($category)->orderBy('name')->get(),
            $this->documents->categoryName($category)
        ), 'product_list.pdf');
    }

    public function inventory(InventoryReportRequest $request, ProductReportService $products)
    {
        [$startDate, $endDate] = $request->dates();
        $stockStatus = $request->input('stock_status');

        return $this->printer->stream($this->documents->inventory(
            $products->inventory($startDate, $endDate, $stockStatus),
            $startDate,
            $endDate,
            $products->stockStatusLabel($stockStatus)
        ), 'inventory_report.pdf');
    }

    public function billingStatements(BillingReportRequest $request, BillingReportService $billing)
    {
        $category = $request->input('category');
        $orders = $billing->orders($request->validated())->orderBy('id')->get();

        return $this->printer->stream($this->documents->billing(
            $orders,
            $billing->discountTotal($orders, $category),
            $request->input('start_date'),
            $request->input('end_date'),
            $request->input('status'),
            $this->documents->categoryName($category)
        ), 'billing_statements.pdf');
    }

    public function facilityStatement(Request $request, FacilityReportService $reports)
    {
        [$dateFrom, $dateTo, $status] = [$request->input('date_from'), $request->input('date_to'), $request->input('status')];
        $facility = $request->input('facility_id') ? Facility::find($request->input('facility_id')) : null;
        $format = fn (?string $date) => $date ? Carbon::parse($date)->format('Y-m-d') : 'all';

        return $this->printer->stream(
            $this->documents->facilityStatement(
                $reports->statementForPdf($request->input('facility_id'), $status, $dateFrom, $dateTo),
                $dateFrom,
                $dateTo,
                $facility?->name,
                $status
            ),
            "facility_billing_statements_{$format($dateFrom)}_to_{$format($dateTo)}" . ($facility ? '_' . Str::slug($facility->name) : '') . '.pdf'
        );
    }
}
