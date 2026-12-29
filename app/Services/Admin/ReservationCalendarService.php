<?php

namespace App\Services\Admin;

use App\Models\Payment;
use App\Support\Reports\DateRange;
use App\Support\Reports\ReportFormat;
use Illuminate\Http\Request;

/**
 * Reservations, day states and overlaps of one month for the reservation calendar.
 */
class ReservationCalendarService
{
    public function __construct(private FacilityUsageService $usage) {}

    public function month(int $year, int $month, ?int $facilityId, ?string $status): array
    {
        $first = now()->setDate($year, $month, 1);
        $range = DateRange::fromRequest(new Request([
            // The grid also shows the last days of the month before and the first of the next one.
            'from' => $first->copy()->startOfMonth()->startOfWeek()->toDateString(),
            'to' => $first->copy()->endOfMonth()->endOfWeek()->toDateString(),
        ]));

        return [
            'from' => $range->dates()[0],
            'to' => $range->dates()[1],
            'reservations' => $this->usage->reservations($range, $facilityId, $status)
                ->when(! $status, fn ($rows) => $rows->where('status', '!=', 'canceled')->values())
                ->map(fn (Payment $payment) => [
                    'id' => $payment->id,
                    'facility' => $payment->availability->facility->name ?? 'Deleted facility',
                    'room' => $payment->availability?->facilityAttribute?->room_name,
                    'customer' => $payment->user->name ?? 'Deleted user',
                    'email' => $payment->user->email ?? null,
                    'phone' => $payment->user->phone_number ?? null,
                    'status' => $payment->status,
                    'status_label' => ReportFormat::status($payment->status),
                    'payment' => $payment->status === 'completed' ? 'Paid' : 'Not paid yet',
                    'amount' => ReportFormat::value((float) $payment->total_price, 'money'),
                    'stay' => $payment->stay,
                    'time' => $this->time($payment),
                    'ranges' => array_map(fn (array $stay) => [$stay['start'], $stay['end'] ?? $stay['start']], $payment->grouped_dates),
                    'url' => route('admin.facilities.reservations.show', $payment->id),
                ])->all(),
            'days' => $facilityId ? ($this->usage->dayStates($range, $facilityId)[$facilityId] ?? (object) []) : (object) [],
            'conflicts' => $this->usage->conflicts($range, $facilityId)->all(),
        ];
    }

    private function time(Payment $payment): ?string
    {
        $day = $payment->availability;

        return $day?->time_start && $day->time_end
            ? date('g:i A', strtotime($day->time_start)) . ' - ' . date('g:i A', strtotime($day->time_end))
            : null;
    }
}
