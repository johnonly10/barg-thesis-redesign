<?php

namespace App\Services\User\Reservations;

use App\Models\Payment;
use App\Notifications\ReservationCreateNotification;

class WholeCapacityBooking extends CapacityBooking
{
    public function book(ReservationDetails $details): Payment
    {
        $attribute = $details->facility->wholePlaceAttribute()
            ?? throw new \Exception('No available facility for whole booking.');

        $price = $details->facility->prices->find($details->get('whole_price_id')) ?? $this->defaultPrice($details, 'whole');
        $dateFrom = $price->is_based_on_days ? $price->date_from : $details->get('date_from');
        $dateTo = $price->is_based_on_days ? $price->date_to : $details->get('date_to');

        $availabilities = $this->blockPerDay($details, $attribute, $dateFrom, $dateTo);
        $payment = $this->createPayment($details, $availabilities->first(), 1);

        if ($details->get('requires_discount_proof')) {
            $this->attachDiscountProof($details, $payment, [$details->get('discount_price_id')]);
        }

        $details->user->notify(new ReservationCreateNotification($payment));

        $transactions = $availabilities->map(fn ($availability) => $this->createTransaction($details, $payment, $availability, $attribute->id, $price->id));

        $this->requestQualificationApproval($details, $availabilities->first());
        $this->reserveAddons($details, $transactions);

        return $payment;
    }
}
