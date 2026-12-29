<?php

namespace App\Services\Shared;

use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Merges the daily availabilities of a reservation into readable date ranges.
 */
class ReservationPeriodService
{
    /**
     * Add the grouped dates and their labels to a payment for display.
     */
    public function attachTo(Payment $payment): void
    {
        $availabilities = $payment->transactionReservations
            ->pluck('availability')
            ->filter()
            ->unique('id')
            ->sortBy('date_from');

        if ($availabilities->isEmpty() && $payment->availability) {
            $availabilities = collect([$payment->availability]);
        }

        $payment->grouped_availabilities = $availabilities;
        $payment->grouped_dates = $this->group($availabilities);
        $payment->reservation_ranges = collect($payment->grouped_dates)
            ->map(fn (array $range) => $this->format($range['start'], $range['end']));
        $payment->reservation_range = $payment->reservation_ranges->join(', ');
    }

    /**
     * Consecutive days become one range, which keeps the time of its first day.
     */
    public function group(Collection $availabilities): array
    {
        $ranges = [];

        foreach ($availabilities as $availability) {
            $last = array_key_last($ranges);

            if ($last !== null && Carbon::parse($ranges[$last]['end'])->addDay()->format('Y-m-d') === $availability->date_from) {
                $ranges[$last]['end'] = $availability->date_to;

                continue;
            }

            $ranges[] = [
                'start' => $availability->date_from,
                'end' => $availability->date_to,
                'time_start' => $availability->time_start,
                'time_end' => $availability->time_end,
            ];
        }

        return $ranges;
    }

    public function format($start, $end): string
    {
        $start = Carbon::parse($start);
        $end = Carbon::parse($end);

        return match (true) {
            $start->equalTo($end) => $start->format('M j, Y'),
            $start->isSameMonth($end) => $start->format('M j') . ' - ' . $end->format('j, Y'),
            $start->isSameYear($end) => $start->format('M j') . ' - ' . $end->format('M j, Y'),
            default => $start->format('M j, Y') . ' - ' . $end->format('M j, Y'),
        };
    }
}
