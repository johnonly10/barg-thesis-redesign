<?php

namespace App\Services\Shared;

use App\Models\AddonTransaction;
use App\Models\Payment;
use App\Models\QualificationApproval;

/**
 * Releases everything a canceled reservation was holding.
 */
class ReservationCancellationService
{
    public function __construct(private AvailabilityRestorationService $availabilities) {}

    /**
     * Give back the capacity and the add-ons, forfeit the add-on payments and cancel the qualification.
     * Expects to run inside a database transaction, once for every reservation.
     */
    public function release(Payment $reservation): void
    {
        $this->availabilities->resetReservationAvailability($reservation);

        foreach ($reservation->transactionReservations as $transaction) {
            foreach ($transaction->addonTransactions as $addonTransaction) {
                $this->releaseAddon($addonTransaction);
            }
        }

        QualificationApproval::whereIn('availability_id', $reservation->transactionReservations->pluck('availability_id')->unique())
            ->where('status', '!=', 'canceled')
            ->update(['status' => 'canceled']);
    }

    private function releaseAddon(AddonTransaction $addonTransaction): void
    {
        if ($addonReservation = $addonTransaction->addonReservation) {
            $addonReservation->update([
                'remaining_quantity' => min(
                    $addonReservation->quantity,
                    ($addonReservation->remaining_quantity ?? 0) + ($addonTransaction->quantity ?? 1)
                ),
                'date_from' => null,
                'date_to' => null,
            ]);
        }

        $addonTransaction->update(['status' => 'forfeit']);

        if ($addonTransaction->addonPayment && ! in_array($addonTransaction->addonPayment->status, ['forfeit', 'refunded'])) {
            // Quietly: the reservation is being canceled already, and AddonPaymentObserver would release it a second time.
            $addonTransaction->addonPayment->updateQuietly(['status' => 'forfeit']);
        }
    }
}
