<?php

namespace App\Observers;

use App\Models\AddonPayment;
use App\Models\Payment;
use App\Services\Shared\ReservationCancellationService;

class AddonPaymentObserver
{
    public function __construct(private ReservationCancellationService $cancellations) {}

    /**
     * Forfeiting an add-on payment cancels the reservation it belongs to.
     */
    public function updated(AddonPayment $addonPayment): void
    {
        if (! $addonPayment->isDirty('status') || $addonPayment->status !== 'forfeit') {
            return;
        }

        $addonPayment->addonTransaction()->get()->each->update(['status' => 'forfeit']);

        Payment::whereHas('transactionReservations.addonTransactions', fn ($query) => $query->where('addon_payment_id', $addonPayment->id))
            ->where('status', '!=', 'canceled')
            ->get()
            ->each(fn (Payment $reservation) => $this->cancellations->cancel($reservation));
    }
}
