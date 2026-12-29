<?php

namespace App\Services\User\Reservations;

use App\Models\Availability;
use App\Models\FacilityAttribute;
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
        $quantity = $price->is_there_a_quantity ? array_sum($details->get('internal_quantity', [])) : 1;

        $availabilities = $this->availabilityPerDay(
            $details->get('date_from'),
            $details->get('date_to'),
            fn (string $day) => $this->takePlaces($details, $attribute, $day, $quantity)
        );

        $payment = $this->createPayment($details, $availabilities->first(), 1);

        if ($details->get('requires_discount_proof')) {
            $this->attachDiscountProof($details, $payment, [$price->id, ...$details->get('internal_discount_price_ids', [])]);
        }

        $details->user->notify(new ReservationCreateNotification($payment));

        $transactions = $availabilities->flatMap(fn ($availability) => $this->createSelectedPriceTransactions($details, $payment, $availability, $attribute, $price));

        $this->requestQualificationApproval($details, $availabilities->first());
        $this->reserveAddons($details, $transactions);

        return $payment;
    }

    private function takePlaces(ReservationDetails $details, FacilityAttribute $attribute, string $day, $quantity): Availability
    {
        $latest = Availability::where('facility_id', $details->facility->id)
            ->where('facility_attribute_id', $attribute->id)
            ->where('date_from', $day)
            ->where('date_to', $day)
            ->orderBy('created_at', 'desc')
            ->first();

        $remaining = ($latest->remaining_capacity ?? $attribute->whole_capacity) - $quantity;

        if ($remaining < 0) {
            throw new \Exception('Not enough capacity available.');
        }

        return Availability::create([
            'facility_id' => $details->facility->id,
            'facility_attribute_id' => $attribute->id,
            'remaining_capacity' => $remaining,
            'date_from' => $day,
            'date_to' => $day,
        ]);
    }
}
