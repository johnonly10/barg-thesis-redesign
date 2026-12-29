<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BillingReportRequest;
use App\Http\Requests\Admin\InventoryReportRequest;
use App\Http\Requests\Admin\SalesReportRequest;
use App\Models\Category;
use App\Models\Facility;
use App\Models\Order;
use App\Services\Admin\Reports\BillingReportService;
use App\Services\Admin\Reports\FacilityReportService;
use App\Services\Admin\Reports\ProductReportService;
use App\Services\Admin\Reports\ReportPeriodService;
use App\Services\Admin\Reports\SalesReportService;
use App\Services\Admin\Reports\UserReportService;
use App\Services\Concerns\PaginatesCollections;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ReportController extends Controller
{
    use PaginatesCollections;

    public function __construct(private ReportPeriodService $periods) {}

    public function sales(SalesReportRequest $request, SalesReportService $sales)
    {
        $year = $request->input('year', now()->year);
        $month = $request->input('month', now()->month);
        $week = $request->input('week', now()->weekOfMonth);

        $weekRange = $this->periods->weekRanges($year, $month)[$week] ?? [now()->startOfWeek(), now()->endOfWeek()];
        $weekdays = $sales->fullWeek($weekRange);

        return view('admin.reports.sales', [
            'orders' => Order::orderBy('created_at', 'DESC')->take(10)->get(),
            'dashboardDatas' => [$sales->rangeSummary($this->periods->monthRange($year, $month))],
            'selectedMonth' => $this->periods->month($month),
            'selectedYear' => $year,
            'selectedWeekId' => $week,
            'sortedDailyDatas' => $weekdays,
        ]
            + $this->salesSeries($sales->monthly($year), 'M', '')
            + $this->salesSeries($sales->weekly($year, $month), 'W', 'W')
            + $this->salesSeries($weekdays, 'D', 'D')
            + $this->periods->options());
    }

    public function salesByDate(SalesReportRequest $request, SalesReportService $sales)
    {
        $hasDates = $request->filled('start_date');
        $range = $hasDates ? $this->periods->customRange($request->start_date, $request->end_date) : [null, null];

        return view('admin.reports.sales-by-date', [
            'chartData' => $hasDates ? $sales->salesByDate($range) : null,
            'startDate' => $range[0],
            'endDate' => $range[1],
            'selectedMonth' => $this->periods->month($request->input('month', now()->month)),
            'selectedYear' => $request->input('year', now()->year),
            'selectedWeekId' => $request->input('week', now()->weekOfMonth),
        ] + $this->periods->options());
    }

    public function users(Request $request, UserReportService $users)
    {
        $year = $request->input('year', now()->year);
        $month = $request->input('month', now()->month);

        return view('admin.reports.users', [
            'recentUsers' => $users->recent(5),
            'selectedMonth' => $month,
            'selectedYear' => $year,
        ]
            + $users->summary()
            + $users->registrations($year, $month, $request->input('week', 1))
            + $this->periods->options());
    }

    public function usersByDate(Request $request, UserReportService $users)
    {
        $year = $request->input('year', now()->year);
        $month = $request->input('month', now()->month);
        $data = [
            'selectedMonth' => $month,
            'selectedYear' => $year,
            'selectedWeekId' => $request->input('week', 1),
        ] + $this->periods->options();

        if ($request->filled('start_date')) {
            $request->validate([
                'start_date' => 'required|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
            ]);

            $range = $this->periods->customRange($request->start_date, $request->end_date);
            $data = [
                'chartData' => $users->registrationsByDate($range),
                'startDate' => $range[0],
                'endDate' => $range[1],
            ] + $users->summary() + $users->registrations($year, $month, $request->input('week', 1)) + $data;
        }

        return view('admin.reports.users-by-date', $data);
    }

    public function products(Request $request, ProductReportService $products)
    {
        return view('admin.reports.products', $products->popularity() + [
            'availableMonths' => $this->periods->months(),
            'yearRange' => $this->periods->years(),
            'selectedMonth' => $request->input('month', now()->month),
            'selectedYear' => $request->input('year', now()->year),
        ]);
    }

    public function productList(Request $request, ProductReportService $products)
    {
        return view('admin.reports.product-list', [
            'products' => $products->listing($request->category)->paginate(15),
            'categories' => Category::all(),
        ]);
    }

    public function inventory(InventoryReportRequest $request, ProductReportService $products)
    {
        [$startDate, $endDate] = $request->dates();

        return view('admin.reports.inventory', [
            'products' => $this->paginateCollection(
                $products->inventory($startDate, $endDate, $request->input('stock_status')),
                20,
                $request->input('page', 1),
                resetKeys: false
            ),
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }

    public function billingStatements(BillingReportRequest $request, BillingReportService $billing)
    {
        $orders = $billing->orders($request->validated())->orderBy('reservation_date', 'desc')->get();

        return view('admin.reports.billing-statements', [
            'orders' => $orders,
            'startDate' => $request->start_date,
            'endDate' => $request->end_date,
            'grandTotal' => $billing->grandTotal($orders, $request->category),
            'discountTotal' => $billing->discountTotal($orders, $request->category),
            'categories' => Category::all(),
        ]);
    }

    public function billingStatement($orderId)
    {
        return view('admin.reports.billing-statement', [
            'order' => Order::with(['user', 'orderItems.product'])->findOrFail($orderId),
        ]);
    }

    public function facilityStatement(Request $request, FacilityReportService $reports)
    {
        return view('admin.reports.facility-statement', [
            'payments' => $reports->statement($request->facility_id, $request->status, $request->date_from, $request->date_to),
            'facilities' => Facility::where('archived', false)->orderBy('name')->get(['id', 'name']),
            'filters' => $request->all(),
        ]);
    }

    /**
     * Chart series and totals in the variables of the sales report view.
     */
    private function salesSeries(Collection $rows, string $seriesSuffix, string $totalSuffix): array
    {
        $columns = [
            'Amount' => 'TotalAmount',
            'ReservationAmount' => 'TotalReservedAmount',
            'PickedUpAmount' => 'TotalPickedUpAmount',
            'CanceledAmount' => 'TotalCanceledAmount',
        ];
        $data = [];

        foreach ($columns as $series => $column) {
            $values = $rows->map(fn ($row) => $row->$column ?? 0);
            $data[$series . $seriesSuffix] = $values->implode(',');
            $data[$column . $totalSuffix] = $values->sum();
        }

        return $data;
    }
}
