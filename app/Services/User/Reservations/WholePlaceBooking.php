<?php

namespace App\Services\User\Reservations;

use App\Models\Payment;

class WholePlaceBooking extends Booking
{
    public function book(ReservationDetails $details): Payment
    {
        $attribute = $details->facility->facilityAttributes->find($details->get('facility_attribute_id'))
            ?? $details->facility->wholePlaceAttribute()
            ?? throw new \Exception('This facility cannot be reserved yet.');
        $price = $this->defaultPrice($details, 'whole');
        $dateFrom = $details->get('date_from');
        $dateTo = $details->get('date_to');

        $availabilities = $this->blockPerDay($details, $attribute, $dateFrom, $dateTo);
        $payment = $this->createPayment($details, $availabilities->first(), 0);
        $this->attachDiscountProof($details, $payment, [$price->id]);

        $transactions = $availabilities->map(fn ($availability) => $this->createTransaction($details, $payment, $availability, $attribute->id, $price->id, 0));

        $this->requestQualificationApproval($details, $availabilities->first());

        $this->addons->reserve(
            $transactions,
            array_map(fn ($addon) => new AddonSelection(
                addonId: (int) $addon['addon_id'],
                type: $addon['addon_type'],
                billingCycle: $addon['billing_cycle'],
                isQuantityBased: (int) $addon['is_quantity_based'] === 1,
                quantity: (int) $addon['quantity'],
                nights: (int) $addon['nights'],
                dateFrom: $addon['date_from'] ?? $dateFrom,
                dateTo: $addon['date_to'] ?? $dateTo,
            ), $details->get('addons', [])),
            array_column($details->get('refundable_addons', []), 'base_price', 'addon_id'),
            $dateFrom,
            $dateTo,
        );

        return $payment;
    }
}
