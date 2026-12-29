<?php

namespace App\Services\Admin\Reports;

use App\Models\MonthName;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Months, weeks and years the reports can be filtered by.
 */
class ReportPeriodService
{
    private const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    public function months(): Collection
    {
        return Cache::remember('available-months', now()->addDay(), fn () => MonthName::orderBy('id')->get());
    }

    public function weeks(): Collection
    {
        return Cache::remember('available-weeks', now()->addDay(), fn () => DB::table('week_names')->orderBy('week_number')->get());
    }

    public function years(): array
    {
        return range(now()->year, now()->year - 10);
    }

    /**
     * Options of the period filters of a report page.
     */
    public function options(): array
    {
        return [
            'availableMonths' => $this->months(),
            'availableWeeks' => $this->weeks(),
            'yearRange' => $this->years(),
        ];
    }

    /**
     * The month with the given number, or January when it does not exist.
     */
    public function month($number): MonthName
    {
        return $this->months()->firstWhere('id', $number) ?: $this->months()->first();
    }

    public function monthRange($year, $month): array
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth();

        return [$start, $start->copy()->endOfMonth()];
    }

    /**
     * Weeks of a month from Monday to Sunday, cut off at the start and end of the month.
     *
     * @return array<int, array{Carbon, Carbon}> keyed by week number
     */
    public function weekRanges($year, $month): array
    {
        [$startOfMonth, $endOfMonth] = $this->monthRange($year, $month);
        $ranges = [];

        for ($week = 1; $week <= 6; $week++) {
            $start = $startOfMonth->copy()->addDays(($week - 1) * 7)->startOfWeek(Carbon::MONDAY);
            $end = $start->copy()->endOfWeek(Carbon::SUNDAY);

            if ($start->lte($endOfMonth)) {
                $ranges[$week] = [$start->max($startOfMonth), $end->min($endOfMonth)];
            }
        }

        return $ranges;
    }

    /**
     * Start and end of the dates chosen in a "from - to" filter. Without an end date only one day is selected.
     */
    public function customRange(string $startDate, ?string $endDate): array
    {
        return [Carbon::parse($startDate)->startOfDay(), Carbon::parse($endDate ?: $startDate)->endOfDay()];
    }

    /**
     * Put rows that have a "DayName" in week order and fill the missing days.
     */
    public function fillWeek(Collection $rows, array $emptyRow): Collection
    {
        $rows = $rows->keyBy('DayName');

        return collect(self::DAYS)->map(fn (string $day) => $rows->get($day, (object) (['DayName' => $day] + $emptyRow)));
    }
}
