<?php

namespace App\Services\User\Reservations;

use App\Models\Payment;

class SharedRoomBooking extends Booking
{
    public function book(ReservationDetails $details): Payment
    {
        $room = $details->facility->facilityAttributes()->find($details->get('facility_attribute_id'))
            ?? throw new \Exception('No room is available for you in this facility.');
        $price = $this->defaultPrice($details, 'individual');
        $dateFrom = $details->get('date_from');
        $dateTo = $details->get('date_to');
        $prices = $this->selectedPrices($details, $price);
        $quantity = array_sum(array_column($prices, 1));
        $availabilities = $this->takePerDay($details, $room, $dateFrom, $dateTo, $quantity);

        $payment = $this->createPayment($details, $availabilities->first(), $quantity);

        if ($details->get('requires_discount_proof')) {
            $this->attachDiscountProof($details, $payment, [
                $details->get('discount_price_id'),
                ...$details->get('internal_discount_price_ids', []),
            ]);
        }

        $transactions = $availabilities->flatMap(fn ($availability) => $this->createSelectedPriceTransactions($details, $payment, $availability, $room, $prices));

        $this->requestQualificationApproval($details, $availabilities->first());

        $addons = $details->get('shared_addons', []);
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
