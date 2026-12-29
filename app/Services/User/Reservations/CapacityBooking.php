<?php

namespace App\Services\User\Reservations;

use Illuminate\Support\Collection;

/**
 * Bookings of a "both" facility that has no rooms.
 */
abstract class CapacityBooking extends Booking
{
    /**
     * Add-ons are linked to the first transaction of each day.
     *
     * @param  Collection<int, TransactionReservation>  $transactions
     */
    protected function reserveAddons(ReservationDetails $details, Collection $transactions): void
    {
        $dateFrom = $details->get('date_from');
        $dateTo = $details->get('date_to');

        $this->addons->reserve(
            $transactions->unique(fn ($transaction) => $transaction->availability->date_from)->values(),
            array_map(fn ($addon) => new AddonSelection(
                addonId: (int) $addon['addon_id'],
                type: $addon['price_type'],
                billingCycle: $addon['billing_cycle'],
                isQuantityBased: (int) $addon['is_quantity'] === 1,
                quantity: (int) $addon['quantity'],
                nights: (int) $addon['days_or_nights'],
                dateFrom: $addon['date_from'] ?? $dateFrom,
                dateTo: $addon['date_to'] ?? $dateTo,
            ), $details->get('addons_breakdown', [])),
            array_column($details->get('refundable_addons', []), 'price', 'addon_id'),
            $dateFrom,
            $dateTo,
        );
    }
}
