<?php

namespace App\Services\Shared;

use App\Models\AddonTransaction;
use App\Models\Facility;
use App\Models\Payment;
use App\Models\QualificationApproval;
use Illuminate\Support\Facades\DB;

/**
 * Cancels a reservation and releases everything it was holding.
 */
class ReservationCancellationService
{
    public function __construct(private AvailabilityService $availabilities) {}

    /**
     * Cancel the reservation, give back its places and add-ons, forfeit the add-on payments and cancel the qualification.
     *
     * @param  array  $details  other columns to save, such as the reason
     * @param  string|null  $onlyFrom  cancel only while the reservation still has this status
     * @return bool false when somebody else canceled or changed it in the meantime
     */
    public function cancel(Payment $reservation, array $details = [], ?string $onlyFrom = null): bool
    {
        // Read before the transaction, so that the transaction starts with the lock and counts the newest bookings.
        $facilityId = $reservation->availability?->facility_id;

        return DB::transaction(function () use ($reservation, $details, $onlyFrom, $facilityId) {
            // The same lock as for new bookings, see ReservationPlacementService.
            Facility::lockForUpdate()->find($facilityId);
            $status = Payment::lockForUpdate()->findOrFail($reservation->id)->status;

            if ($status === 'canceled' || ($onlyFrom && $status !== $onlyFrom)) {
                return false;
            }

            $reservation->update(['status' => 'canceled'] + $details);
            // One line for every booked day
            $reservation->transactionReservations->each->update(['status' => 'canceled']);
            $this->release($reservation);

            return true;
        });
    }

    private function release(Payment $reservation): void
    {
        $this->availabilities->refreshReservation($reservation);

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
