<?php

namespace App\Services\User\Reservations;

use App\Models\Payment;
use App\Notifications\ReservationCreateNotification;
use App\Services\Shared\AvailabilityService;

class IndividualBooking extends Booking
{
    public function __construct(
        AddonReservationService $addons,
        AvailabilityService $availabilities,
        private IndividualAddonService $individualAddons,
    ) {
        parent::__construct($addons, $availabilities);
    }

    public function book(ReservationDetails $details): Payment
    {
        $room = $details->facility->facilityAttributes()->findOrFail($details->get('facility_attribute_id'));

        $availabilities = $this->takePerDay($details, $room, $details->get('date_from'), $details->get('date_to'), 1);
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
}
