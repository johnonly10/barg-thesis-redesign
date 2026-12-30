<?php

namespace App\Services\Shared;

use App\Models\Payment;
use App\Notifications\ReservationCanceledNotification;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Cancels reservations that are still unpaid two weeks before they start.
 */
class UnpaidReservationService
{
    public const DAYS_BEFORE_START = 14;

    public function __construct(private ReservationCancellationService $cancellations) {}

    /**
     * Pending reservations whose first day is exactly two weeks away.
     */
    public function due(): Collection
    {
        $date = $this->dueDate();

        return Payment::with([
            'availability.facility',
            'transactionReservations.availability',
            'transactionReservations.addonTransactions.addonPayment',
            'transactionReservations.addonTransactions.addonReservation',
            'user',
        ])
            ->where('status', 'pending')
            ->whereHas('transactionReservations.availability', fn ($query) => $query->whereDate('date_from', '=', $date))
            ->get()
            ->filter(fn (Payment $reservation) => Carbon::parse($this->startDate($reservation))->toDateString() === $date);
    }

    public function dueDate(): string
    {
        return now()->addDays(self::DAYS_BEFORE_START)->toDateString();
    }

    /**
     * @return bool false when the reservation was paid or canceled in the meantime
     */
    public function cancel(Payment $reservation): bool
    {
        $start = Carbon::parse($this->startDate($reservation));
        $daysUntilStart = now()->diffInDays($start, false);

        $isCanceled = $this->cancellations->cancel($reservation, [
            'canceled_at' => now(),
            'cancellation_reason' => "Reservation automatically canceled: Payment not received. Reservation starts in {$daysUntilStart} days (on {$start->format('M d, Y')}). Payment was required 2 weeks before the start date.",
            'updated_by' => null,
        ], onlyFrom: 'pending');

        if ($isCanceled) {
            // The cancellation stands even when the customer cannot be notified.
            rescue(fn () => $reservation->user->notify(new ReservationCanceledNotification($reservation, true)));
        }

        return $isCanceled;
    }

    private function startDate(Payment $reservation): ?string
    {
        return $reservation->transactionReservations->pluck('availability.date_from')->filter()->min();
    }
}
