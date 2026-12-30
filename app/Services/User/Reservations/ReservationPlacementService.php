<?php

namespace App\Services\User\Reservations;

use App\Models\Facility;
use App\Models\Payment;
use App\Models\User;
use App\Services\Shared\AvailabilityService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ReservationPlacementService
{
    public function __construct(private AvailabilityService $availabilities) {}

    /**
     * Save the reservation. Everything is rolled back when a step fails.
     *
     * @throws \Exception when the facility is not available
     */
    public function place(User $user, array $data, ?string $qualificationPath, ?string $discountProofPath): Payment
    {
        return DB::transaction(function () use ($user, $data, $qualificationPath, $discountProofPath) {
            // Bookings of one facility are handled one after the other, so that two customers cannot take the same place.
            $facility = Facility::with(['prices', 'facilityAttributes'])->lockForUpdate()->findOrFail($data['facility_id'] ?? null);

            if ($facility->isUnderMaintenance()) {
                throw new \Exception('This facility is under maintenance and cannot be reserved at the moment.');
            }

            $payment = app($this->bookingFor($facility, $data['booking_type'] ?? null))
                ->book(new ReservationDetails($user, $facility, $data, $qualificationPath, $discountProofPath));
            $this->availabilities->refreshReservation($payment);

            return $payment;
        });
    }

    /**
     * Store an attachment of the reservation form on the private disk. The name is random and the extension
     * comes from the content, because a customer could name a file so that it runs as a page in the browser.
     */
    public function storeAttachment(?UploadedFile $file, string $folder): ?string
    {
        return $file?->store($folder, 'local') ?: null;
    }

    /** @return class-string<Booking> */
    private function bookingFor(Facility $facility, ?string $bookingType): string
    {
        return match (true) {
            $facility->facility_type === 'individual' => IndividualBooking::class,
            $facility->facility_type === 'whole_place' => WholePlaceBooking::class,
            $facility->isBookedByRoom() && $bookingType === 'shared' => SharedRoomBooking::class,
            $facility->isBookedByRoom() && $bookingType === 'whole' => WholeRoomBooking::class,
            $facility->isBookedByCapacity() && $bookingType === 'shared' => SharedCapacityBooking::class,
            $facility->isBookedByCapacity() && $bookingType === 'whole' => WholeCapacityBooking::class,
            default => throw new \Exception('Invalid booking type.'),
        };
    }
}
