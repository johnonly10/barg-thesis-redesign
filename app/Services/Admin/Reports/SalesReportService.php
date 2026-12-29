<?php

namespace App\Services\Admin\Reports;

use App\Models\Order;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Order totals per status for the dashboard and the sales reports.
 */
class SalesReportService
{
    private const EMPTY_TOTALS = [
        'TotalAmount' => 0,
        'TotalReservedAmount' => 0,
        'TotalPickedUpAmount' => 0,
        'TotalCanceledAmount' => 0,
    ];

    private const TOTALS_SQL = "SUM(total) AS TotalAmount,
        SUM(IF(status = 'reserved', total, 0)) AS TotalReservedAmount,
        SUM(IF(status = 'pickedup', total, 0)) AS TotalPickedUpAmount,
        SUM(IF(status = 'canceled', total, 0)) AS TotalCanceledAmount";

    private const COUNTS_SQL = "COUNT(*) AS Total,
        SUM(IF(status = 'reserved', 1, 0)) AS TotalReserved,
        SUM(IF(status = 'pickedup', 1, 0)) AS TotalPickedUp,
        SUM(IF(status = 'canceled', 1, 0)) AS TotalCanceled";

    public function __construct(private ReportPeriodService $periods) {}

    /**
     * Amounts and number of orders of a whole year.
     */
    public function yearSummary($year): object
    {
        return $this->orders()->selectRaw(self::TOTALS_SQL . ', ' . self::COUNTS_SQL)->whereYear('created_at', $year)->first();
    }

    public function rangeSummary(array $range): object
    {
        return $this->orders()->selectRaw(self::TOTALS_SQL . ', ' . self::COUNTS_SQL)->whereBetween('created_at', $range)->first();
    }

    /**
     * One row per month of the year.
     */
    public function monthly($year): Collection
    {
        $rows = $this->orders()
            ->selectRaw('MONTH(created_at) AS MonthNo, ' . self::TOTALS_SQL)
            ->whereYear('created_at', $year)
            ->groupByRaw('MONTH(created_at)')
            ->get()
            ->keyBy('MonthNo');

        return collect(range(1, 12))->map(fn (int $month) => $rows->get($month, (object) array_map(fn () => '0.00', self::EMPTY_TOTALS)));
    }

    /**
     * One row per week of the month, keyed by week number.
     */
    public function weekly($year, $month): Collection
    {
        return collect($this->periods->weekRanges($year, $month))
            ->map(fn (array $range) => $this->orders()->selectRaw(self::TOTALS_SQL)->whereBetween('created_at', $range)->first());
    }

    /**
     * One row per weekday that has orders, starting on Sunday.
     */
    public function daily(array $range): Collection
    {
        return $this->orders()
            ->selectRaw('DAYOFWEEK(created_at) AS DayNo, DAYNAME(created_at) AS DayName, ' . self::TOTALS_SQL)
            ->whereBetween('created_at', $range)
            ->groupByRaw('DAYOFWEEK(created_at), DAYNAME(created_at)')
            ->orderBy('DayNo')
            ->get();
    }

    /**
     * One row for each day of the week, from Monday to Sunday.
     */
    public function fullWeek(array $range): Collection
    {
        return $this->periods->fillWeek($this->daily($range), self::EMPTY_TOTALS);
    }

    /**
     * Chart series and totals in the format of the dashboard charts.
     */
    public function chart(Collection $rows, array $categories): array
    {
        $rows = $rows->values();

        return [
            'chartData' => [
                'categories' => $categories,
                'series' => [
                    ['name' => 'Total', 'data' => $rows->pluck('TotalAmount')->toArray()],
                    ['name' => 'Reserved', 'data' => $rows->pluck('TotalReservedAmount')->toArray()],
                    ['name' => 'Picked Up', 'data' => $rows->pluck('TotalPickedUpAmount')->toArray()],
                    ['name' => 'Canceled', 'data' => $rows->pluck('TotalCanceledAmount')->toArray()],
                ],
            ],
            'totals' => [
                'total' => $rows->sum('TotalAmount'),
                'reserved' => $rows->sum('TotalReservedAmount'),
                'pickedUp' => $rows->sum('TotalPickedUpAmount'),
                'canceled' => $rows->sum('TotalCanceledAmount'),
            ],
        ];
    }

    /**
     * Sales per date of a custom date range.
     */
    public function salesByDate(array $range): array
    {
        $rows = Order::selectRaw('DATE(created_at) as date, ' . self::TOTALS_SQL)
            ->whereBetween('created_at', $range)
            ->groupBy('date')
            ->orderBy('date')
            ->get();
        $summary = $this->rangeSummary($range);

        return [
            'dates' => $rows->pluck('date')->toArray(),
            'total_sales' => $rows->pluck('TotalAmount')->toArray(),
            'reserved_sales' => $rows->pluck('TotalReservedAmount')->toArray(),
            'pickedup_sales' => $rows->pluck('TotalPickedUpAmount')->toArray(),
            'canceled_sales' => $rows->pluck('TotalCanceledAmount')->toArray(),
            'total_orders' => $summary->Total,
            'reserved_sales_total' => $summary->TotalReservedAmount ?? 0,
            'pickedup_sales_total' => $summary->TotalPickedUpAmount ?? 0,
            'canceled_sales_total' => $summary->TotalCanceledAmount ?? 0,
        ];
    }

    private function orders()
    {
        return DB::table('orders');
    }
}
