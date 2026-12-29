<?php

namespace App\Services\User\Reservations;

use App\Models\Payment;
use Illuminate\Support\Collection;

/**
 * Add-ons of a placed reservation as the customer sees them on its details page.
 */
class ReservationAddonOverviewService
{
    /**
     * Add-ons that are part of the price, each once with the dates it was booked for.
     */
    public function nonRefundable(Payment $payment): Collection
    {
        return $payment->addonTransactions
            ->filter(fn ($transaction) => $transaction->addon
                && ! $transaction->addon->is_refundable
                && $transaction->addonReservation)
            ->groupBy('addon.id')
            ->map(function (Collection $transactions) {
                $first = $transactions->first();

                return [
                    'name' => $first->addon->name,
                    'base_price' => $first->addon->base_price,
                    'billing_cycle' => $first->addon->billing_cycle,
                    'date_from' => $transactions->pluck('addonReservation.date_from')->filter()->min(),
                    'date_to' => $transactions->pluck('addonReservation.date_to')->filter()->max(),
                    'quantity' => $first->addonReservation->quantity,
                    'days' => $first->addonReservation->days,
                ];
            })
            ->values();
    }

    /**
     * Fees that are returned after the reservation, with their total and any downpayment.
     */
    public function refundable(Payment $payment): array
    {
        $transactions = $payment->addonTransactions
            ->filter(fn ($transaction) => $transaction->addon && $transaction->addon->is_refundable)
            ->values();

        return [
            'items' => $transactions->pluck('addon'),
            'status' => $transactions->first()?->status,
            'total' => $transactions->sum('addon.base_price'),
            'downpayment' => $transactions->sum(fn ($transaction) => max(0, $transaction->addonPayment?->downpayment_amount ?? 0)),
        ];
    }
}
