<?php

namespace App\Services\Admin\Reports;

use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FacilityReportService
{
    private const STATEMENT_RELATIONS = [
        'user',
        'availability.facility',
        'availability.facilityAttribute',
        'transactionReservations.availability',
    ];

    public function __construct(private ReportPeriodService $periods) {}

    public function summary(): array
    {
        $statuses = Payment::groupBy('status')->selectRaw('status, count(*) as total')->pluck('total', 'status');

        return [
            'total_reservations' => $statuses->sum(),
            'total_amount_reserved' => Payment::where('status', 'completed')->sum('total_price'),
            'total_completed' => $statuses['completed'] ?? 0,
            'total_canceled' => $statuses['canceled'] ?? 0,
            'total_pending' => $statuses['pending'] ?? 0,
            'total_facilities_reserved' => Payment::distinct('availability_id')->count('availability_id'),
        ];
    }

    /**
     * Income of completed reservations, grouped for the chart of the facility report.
     */
    public function chart(string $filter, $year, $month, $week): Collection
    {
        if ($filter === 'daily' && (! $week || ! $month || ! $year)) {
            return collect();
        }

        $query = Payment::where('status', 'completed')
            ->when($year, fn (Builder $query) => $query->whereYear('created_at', $year));

        $query = match ($filter) {
            'daily' => $query->whereBetween('created_at', $this->weekOfMonth($year, $month, $week))
                ->selectRaw('DAYNAME(created_at) as label, SUM(total_price) as total, WEEKDAY(created_at) + 1 as day_index')
                ->groupBy('label', 'day_index')
                ->orderBy('day_index'),
            'weekly' => $query->when($month && $year, fn (Builder $query) => $query->whereMonth('created_at', $month))
                ->selectRaw('WEEK(created_at, 1) as week, SUM(total_price) as total')
                ->groupBy('week')
                ->orderBy('week'),
            'yearly' => $query->selectRaw('YEAR(created_at) as label, SUM(total_price) as total')
                ->groupBy('label')
                ->orderBy('label'),
            default => $query->selectRaw('MONTHNAME(created_at) as label, MONTH(created_at) as month_num, SUM(total_price) as total')
                ->groupBy('label', 'month_num')
                ->orderBy('month_num'),
        };

        return $query->get();
    }

    public function filterOptions(): array
    {
        return [
            'daily' => DB::table('daily_names')->orderByRaw("FIELD(name, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday')")->get(),
            'weekly' => $this->periods->weeks(),
            'monthly' => DB::table('month_names')->orderBy('id')->get(),
            'years' => array_map(fn (int $year) => ['value' => $year, 'label' => $year], range(now()->year, now()->year - 5)),
        ];
    }

    /**
     * Data of the downloadable facility report.
     */
    public function pdfData(string $filter, $year, $month, $week): array
    {
        $payments = Payment::with(['user', 'availability.facility'])
            ->when($year, fn (Builder $query) => $query->whereYear('created_at', $year))
            ->when(
                $filter === 'daily' && $week && $month && $year,
                fn (Builder $query) => $query->whereBetween('created_at', $this->weekOfMonth($year, $month, $week)),
                fn (Builder $query) => $query->when($month && $filter !== 'yearly', fn (Builder $q) => $q->whereMonth('created_at', $month))
            )
            ->get();

        $byStatus = fn (string $status) => $payments->where('status', $status);
        $monthName = Carbon::create()->month((int) $month)->format('F');

        return [
            'facilityName' => 'All Facilities',
            'reportPeriod' => match ($filter) {
                'daily' => "Daily Report for Week $week of $monthName $year",
                'weekly' => "Weekly Report for $monthName $year",
                'monthly' => "Monthly Report for $year",
                'yearly' => "Yearly Report for $year",
                default => ucfirst($filter) . ' Report',
            },
            'totalReservations' => $payments->count(),
            'completedReservations' => $byStatus('completed')->count(),
            'canceledReservations' => $byStatus('canceled')->count(),
            'pendingReservations' => $byStatus('pending')->count(),
            'totalReservedAmount' => $payments->sum('total_price'),
            'totalCompletedAmount' => $byStatus('completed')->sum('total_price'),
            'totalCanceledAmount' => $byStatus('canceled')->sum('total_price'),
            'reservations' => $payments->map(fn (Payment $payment) => (object) [
                'date' => $payment->created_at->format('Y-m-d'),
                'user_name' => $payment->user->name ?? '',
                'status' => $payment->status,
                'amount' => $payment->total_price,
            ]),
        ];
    }

    /**
     * Reservations of the statement page. Stays that overlap the chosen dates are included.
     */
    public function statement($facilityId, ?string $status, ?string $dateFrom, ?string $dateTo): Collection
    {
        return $this->statementQuery($facilityId, $status)
            ->when($dateFrom, fn (Builder $query) => $query->whereRelation('transactionReservations.availability', 'date_to', '>=', $dateFrom))
            ->when($dateTo, fn (Builder $query) => $query->whereRelation('transactionReservations.availability', 'date_from', '<=', $dateTo))
            ->get()
            ->each(fn (Payment $payment) => $this->attachStay($payment));
    }

    /**
     * Reservations of the statement PDF, which looks at the first day of the reservation when both dates are chosen.
     */
    public function statementForPdf($facilityId, ?string $status, ?string $dateFrom, ?string $dateTo): Collection
    {
        return $this->statementQuery($facilityId, $status)
            ->when($dateFrom && $dateTo, function (Builder $query) use ($dateFrom, $dateTo) {
                $range = [Carbon::parse($dateFrom)->startOfDay(), Carbon::parse($dateTo)->endOfDay()];

                $query->whereHas('availability', fn ($availability) => $availability->where(fn ($q) => $q
                    ->whereBetween('date_from', $range)
                    ->orWhereBetween('date_to', $range)));
            })
            ->get()
            ->each(fn (Payment $payment) => $this->attachStay($payment))
            ->when($dateFrom, fn ($payments) => $payments->filter(fn ($payment) => $payment->date_to && $payment->date_to >= $dateFrom))
            ->when($dateTo, fn ($payments) => $payments->filter(fn ($payment) => $payment->date_from && $payment->date_from <= $dateTo));
    }

    private function statementQuery($facilityId, ?string $status): Builder
    {
        return Payment::with(self::STATEMENT_RELATIONS)
            ->when($facilityId, fn (Builder $query) => $query->whereRelation('availability', 'facility_id', $facilityId))
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->orderBy('created_at', 'desc');
    }

    /**
     * First and last day of the whole reservation.
     */
    private function attachStay(Payment $payment): void
    {
        $days = $payment->transactionReservations
            ->pluck('availability')
            ->filter(fn ($availability) => $availability?->date_from && $availability->date_to);

        $payment->date_from = $days->min('date_from') ?? $payment->availability?->date_from;
        $payment->date_to = $days->max('date_to') ?? $payment->availability?->date_to;
    }

    /**
     * Seven days counted from the first of the month, cut off at its end.
     */
    private function weekOfMonth($year, $month, $week): array
    {
        $startOfMonth = Carbon::create($year, $month, 1);
        $start = $startOfMonth->copy()->addDays(7 * ($week - 1));

        return [$start, $start->copy()->addDays(6)->min($startOfMonth->copy()->endOfMonth())];
    }
}
