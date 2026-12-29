<?php

namespace App\Services\Admin;

use App\Models\Facility;
use App\Models\Payment;
use App\Support\Reports\DateRange;
use Carbon\CarbonImmutable;

/**
 * Use, income and coming reservations of one facility for its details page.
 */
class FacilityInsightService
{
    public function __construct(private FacilityUsageService $usage) {}

    public function data(Facility $facility): array
    {
        $payments = Payment::whereRelation('availability', 'facility_id', $facility->id)->get(['id', 'status', 'total_price', 'created_at']);
        $start = CarbonImmutable::today()->subMonths(11)->startOfMonth();
        $months = collect(range(0, 11))->map(fn (int $offset) => $start->addMonths($offset));
        $kept = $payments->where('status', '!=', 'canceled')->countBy(fn (Payment $payment) => $payment->created_at->format('Y-m'));
        $today = today()->toDateString();

        return [
            'total' => $payments->count(),
            'pending' => $payments->where('status', 'pending')->count(),
            'revenue' => $payments->where('status', 'completed')->sum('total_price'),
            'cancellation' => $payments->count() ? $payments->where('status', 'canceled')->count() / $payments->count() * 100 : 0,
            'utilization' => $this->usage->utilization(DateRange::preset('month'), $facility->id)->first(),
            'trend' => [
                'labels' => $months->map->format('M Y')->all(),
                'values' => $months->map(fn ($month) => (int) ($kept[$month->format('Y-m')] ?? 0))->all(),
            ],
            'upcoming' => $this->usage->query()
                ->whereIn('status', ['pending', 'reserved'])
                ->whereHas('availability', fn ($query) => $query->where('facility_id', $facility->id))
                ->where(fn ($query) => $query
                    ->whereHas('transactionReservations.availability', fn ($day) => $day->where('date_to', '>=', $today))
                    ->orWhereHas('availability', fn ($day) => $day->where('date_to', '>=', $today)))
                ->get()
                ->each($this->usage->attachStay(...))
                ->sortBy('date_from')->take(8)->values(),
        ];
    }
}
