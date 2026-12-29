<?php

namespace App\Services\Shared;

use App\Models\Availability;
use App\Models\FacilityAttribute;
use App\Models\Payment;
use Illuminate\Support\Facades\Log;

/**
 * Gives the capacity of canceled reservations back to their availability records.
 */
class AvailabilityRestorationService
{
    /**
     * Restore every day of a reservation. The quantities of all its prices on a day are added up.
     */
    public function resetReservationAvailability(Payment $reservation): void
    {
        $facilityType = $this->facilityType($reservation);

        foreach ($reservation->transactionReservations->groupBy('availability_id') as $availabilityId => $transactions) {
            $availability = Availability::lockForUpdate()->find($availabilityId);

            if ($availability) {
                $this->restoreCapacity($availability, (int) $transactions->sum('quantity'), $facilityType);
            }
        }
    }

    private function facilityType(Payment $reservation): string
    {
        return $reservation->load(['availability.facility', 'transactionReservations'])->availability->facility->facility_type;
    }

    private function restoreCapacity(Availability $availability, int $quantity, string $facilityType): void
    {
        $attribute = $availability->facilityAttribute;

        if (! $attribute) {
            Log::warning('No facility attribute found for availability', ['availability_id' => $availability->id]);

            return;
        }

        $original = $this->originalCapacity($attribute, $facilityType);

        // A fully blocked place was booked as a whole.
        $wasBookedAsWhole = $facilityType === 'whole_place'
            || ($facilityType === 'both' && $quantity === 1 && $availability->remaining_capacity === 0);
        $restored = $wasBookedAsWhole ? $original : min($original, $availability->remaining_capacity + $quantity);

        Log::info('Restoring capacity', [
            'availability_id' => $availability->id,
            'old_capacity' => $availability->remaining_capacity,
            'new_capacity' => $restored,
        ]);

        $availability->remaining_capacity = $restored;
        $availability->save();
    }

    private function originalCapacity(FacilityAttribute $attribute, string $facilityType): int
    {
        return match ($facilityType) {
            'whole_place' => $attribute->whole_capacity ?? $attribute->capacity ?? 0,
            'both' => max($attribute->capacity ?? 0, $attribute->whole_capacity ?? 0),
            default => $attribute->capacity ?? 0,
        };
    }
}
