<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\DashboardService;
use App\Services\Admin\Reports\ReportPeriodService;
use App\Services\Admin\Reports\SalesReportService;
use App\Support\Reports\DateRange;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private SalesReportService $sales,
        private ReportPeriodService $periods,
    ) {}

    public function index(Request $request, DashboardService $dashboard)
    {
        return view('admin.dashboard', $dashboard->data(DateRange::fromRequest($request, 'year'), $request->input('unit')) + [
            'yearRange' => $this->periods->years(),
        ]);
    }

    /**
     * Chart data of the dashboard: per month, per week of a month, or per day of a week.
     */
    public function data(Request $request)
    {
        $year = $request->input('year', now()->year);
        $month = $request->input('month', now()->month);

        return response()->json(match ($request->input('view', 'monthly')) {
            'weekly' => $this->weekly($year, $month),
            'daily' => $this->daily($year, $month, $request->input('week', 1)),
            default => $this->monthly($year),
        });
    }

    public function months()
    {
        return response()->json(['months' => $this->periods->months()]);
    }

    public function weeks(Request $request)
    {
        $ranges = $this->periods->weekRanges($request->input('year', now()->year), $request->input('month', now()->month));

        return response()->json([
            'weeks' => array_map(fn (int $week) => ['number' => $week, 'label' => "Week {$week}"], array_keys($ranges)),
        ]);
    }

    private function monthly($year): array
    {
        return [
            'view' => 'monthly',
            'year' => $year,
            'summary' => $this->sales->yearSummary($year),
        ] + $this->sales->chart(
            $this->sales->monthly($year),
            ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
        );
    }

    private function weekly($year, $month): array
    {
        $rows = $this->sales->weekly($year, $month);

        return ['view' => 'weekly', 'year' => $year, 'month' => $month]
            + $this->sales->chart($rows, $rows->keys()->map(fn (int $week) => "Week $week")->all());
    }

    private function daily($year, $month, $week): array
    {
        $ranges = $this->periods->weekRanges($year, $month);
        $week = isset($ranges[$week]) ? $week : 1;
        $rows = $this->sales->daily($ranges[$week]);

        return ['view' => 'daily', 'year' => $year, 'month' => $month, 'week' => $week]
            + $this->sales->chart($rows, $rows->pluck('DayName')->all());
    }
}
