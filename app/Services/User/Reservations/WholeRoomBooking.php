<?php

namespace App\Services\User\Reservations;

use App\Models\Payment;

class WholeRoomBooking extends Booking
{
    public function book(ReservationDetails $details): Payment
    {
        $room = $details->facility->facilityAttributes()->find($details->get('selected_room_id'))
            ?? throw new \Exception('Please select a room of this facility.');
        $price = $this->defaultPrice($details, 'whole');
        $hasFixedPeriod = $price->is_based_on_days && $price->date_from && $price->date_to;
        $dateFrom = $hasFixedPeriod ? $price->date_from : $details->get('date_from');
        $dateTo = $hasFixedPeriod ? $price->date_to : $details->get('date_to');

        $availabilities = $this->blockPerDay($details, $room, $dateFrom, $dateTo);
        $payment = $this->createPayment($details, $availabilities->first(), 1);
        $transactions = $availabilities->map(fn ($availability) => $this->createTransaction($details, $payment, $availability, $room->id, $price->id));

        $this->requestQualificationApproval($details, $availabilities->first());

        $addons = $details->get('whole_addons', []);
        $this->addons->reserve(
            $transactions,
            AddonSelection::fromForm($addons, $dateFrom, $dateTo),
            AddonSelection::refundablesFromForm($addons),
            $dateFrom,
            $dateTo,
        );

        return $payment;
    }
}
