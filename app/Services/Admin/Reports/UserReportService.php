<?php

namespace App\Services\Admin\Reports;

use App\Models\User;
use Illuminate\Support\Collection;

class UserReportService
{
    public function __construct(private ReportPeriodService $periods) {}

    /**
     * Totals shown on top of the user reports.
     */
    public function summary(): array
    {
        $totalUsers = User::count();
        $newUsersThisMonth = User::whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count();

        return [
            'totalUsers' => $totalUsers,
            'newUsersThisMonth' => $newUsersThisMonth,
            'activeUsers' => User::where('isDefault', false)->count(),
            'growthRate' => $totalUsers > 0 ? ($newUsersThisMonth / $totalUsers) * 100 : 0,
        ];
    }

    /**
     * Registrations per month, week and weekday as comma separated chart data.
     */
    public function registrations($year, $month, $week): array
    {
        $weekRanges = $this->periods->weekRanges($year, $month);
        $week = array_key_exists($week, $weekRanges) ? $week : 1;

        return [
            'userRegistrationsByMonth' => $this->perMonth($year),
            'weeklyChartData' => $this->perWeek($year, $month),
            'dailyChartData' => $this->perWeekday($weekRanges[$week]),
            'selectedWeekId' => $week,
        ];
    }

    public function recent(int $limit): Collection
    {
        return User::orderBy('created_at', 'DESC')->take($limit)->get();
    }

    /**
     * Registrations per date and role of a custom date range.
     */
    public function registrationsByDate(array $range): array
    {
        $counts = 'COUNT(id) as total_users,
            COUNT(CASE WHEN role = "student" THEN 1 END) as total_students,
            COUNT(CASE WHEN role = "employee" THEN 1 END) as total_employees,
            COUNT(CASE WHEN role = "non-employee" THEN 1 END) as total_non_employees';

        $rows = User::selectRaw("DATE(created_at) as date, $counts")
            ->whereBetween('created_at', $range)
            ->groupBy('date')
            ->orderBy('date')
            ->get();
        $columns = ['total_users', 'total_students', 'total_employees', 'total_non_employees'];

        return ['dates' => $rows->pluck('date')->toArray()]
            + collect($columns)->mapWithKeys(fn ($column) => [$column => $rows->pluck($column)->toArray()])->all()
            + collect($columns)->mapWithKeys(fn ($column) => ["{$column}_count" => $rows->sum($column)])->all();
    }

    private function perMonth($year): string
    {
        $counts = User::whereYear('created_at', $year)
            ->selectRaw('MONTH(created_at) as number, COUNT(*) as total')
            ->groupBy('number')
            ->pluck('total', 'number');

        return $this->series($counts, range(1, 12));
    }

    private function perWeek($year, $month): string
    {
        $counts = User::whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->selectRaw('WEEK(created_at, 1) - WEEK(DATE_SUB(created_at, INTERVAL DAYOFMONTH(created_at)-1 DAY), 1) + 1 as number, COUNT(*) as total')
            ->groupBy('number')
            ->pluck('total', 'number');

        return $this->series($counts, range(1, 6));
    }

    private function perWeekday(array $range): string
    {
        $counts = User::whereBetween('created_at', $range)
            ->selectRaw('WEEKDAY(created_at) as number, COUNT(*) as total')
            ->groupBy('number')
            ->pluck('total', 'number');

        return $this->series($counts, range(0, 6));
    }

    private function series(Collection $counts, array $numbers): string
    {
        return implode(',', array_map(fn (int $number) => $counts[$number] ?? 0, $numbers));
    }
}
