<?php

namespace App\Services\User\Reservations;

use App\Models\Availability;
use App\Models\FacilityAttribute;
use App\Models\Payment;
use App\Notifications\ReservationCreateNotification;

class IndividualBooking extends Booking
{
    public function __construct(
        AddonReservationService $addons,
        private IndividualAddonService $individualAddons,
    ) {
        parent::__construct($addons);
    }

    public function book(ReservationDetails $details): Payment
    {
        $room = FacilityAttribute::findOrFail($details->get('facility_attribute_id'));

        if ($room->capacity <= 0) {
            throw new \Exception('No capacity available for this room.');
        }

        $dateFrom = $details->get('date_from');
        $dateTo = $details->get('date_to');

        $availabilities = $dateFrom && $dateTo
            ? $this->availabilityPerDay($dateFrom, $dateTo, fn (string $day) => $this->takeOnePlace($details, $room, $day, $day, ": $day"))
            : collect([$this->takeOnePlace($details, $room, $dateFrom, $dateTo, '.')]);

        $payment = $this->createPayment($details, $availabilities->first(), 1);
        $internalDiscountIds = $details->get('internal_discount_price_ids', []);

        if ($details->get('requires_discount_proof')) {
            $this->attachDiscountProof($details, $payment, [$details->get('discount_price_id'), ...$internalDiscountIds]);
        }

        $details->user->notify(new ReservationCreateNotification($payment));

        $priceId = $details->get('price_id') ?: ($internalDiscountIds[0] ?? null);
        $transactions = $availabilities->map(fn ($availability) => $this->createTransaction($details, $payment, $availability, $room->id, $priceId));

        $this->individualAddons->reserve($details->data, $transactions);
        $this->requestQualificationApproval($details, $availabilities->first());

        return $payment;
    }

    private function takeOnePlace(ReservationDetails $details, FacilityAttribute $room, ?string $from, ?string $to, string $suffix): Availability
    {
        $latest = Availability::where('facility_id', $details->facility->id)
            ->where('facility_attribute_id', $room->id)
            ->where('date_from', $from)
            ->where('date_to', $to)
            ->orderBy('created_at', 'desc')
            ->first();

        if ($latest && $latest->remaining_capacity <= 0) {
            throw new \Exception('No capacity available for this date' . $suffix);
        }

        return Availability::create([
            'facility_id' => $details->facility->id,
            'facility_attribute_id' => $room->id,
            'remaining_capacity' => ($latest->remaining_capacity ?? $room->capacity) - 1,
            'date_from' => $from,
            'date_to' => $to,
        ]);
    }
}
