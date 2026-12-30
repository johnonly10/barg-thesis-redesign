<?php

namespace App\Services\User\Reservations;

use App\Models\Payment;
use App\Notifications\ReservationCreateNotification;

class SharedCapacityBooking extends CapacityBooking
{
    public function book(ReservationDetails $details): Payment
    {
        $attribute = $details->facility->facilityAttributes->first(fn ($attribute) => $attribute->whole_capacity > 0
            && in_array($attribute->sex_restriction, [null, $details->user->sex], true));

        if (! $attribute) {
            throw new \Exception('No available facility matching your criteria.');
        }

        $price = $this->defaultPrice($details, 'individual');
        $prices = $this->selectedPrices($details, $price);
        $availabilities = $this->takePerDay($details, $attribute, $details->get('date_from'), $details->get('date_to'), array_sum(array_column($prices, 1)));

        $payment = $this->createPayment($details, $availabilities->first(), 1);

        if ($details->get('requires_discount_proof')) {
            $this->attachDiscountProof($details, $payment, [$price->id, ...$details->get('internal_discount_price_ids', [])]);
        }

        $details->user->notify(new ReservationCreateNotification($payment));

        $transactions = $availabilities->flatMap(fn ($availability) => $this->createSelectedPriceTransactions($details, $payment, $availability, $attribute, $prices));

        $this->requestQualificationApproval($details, $availabilities->first());
        $this->reserveAddons($details, $transactions);

        return $payment;
    }
}
