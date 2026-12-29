<?php

namespace App\Services\User\Reservations;

use App\Models\Addon;
use App\Models\AddonPayment;
use App\Models\AddonReservation;
use App\Models\AddonTransaction;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

/**
 * Add-ons of individual bookings. These keep their own stock rules: daily items do not
 * count what others reserved that day, and a refundable payment shares the add-on reservation.
 */
class IndividualAddonService
{
    /**
     * @param  array  $data  the "reservation_data" of the session
     * @param  Collection<int, TransactionReservation>  $transactions
     */
    public function reserve(array $data, Collection $transactions): void
    {
        $reservations = $this->createReservations($data);
        $payments = $this->createRefundablePayments($data, $reservations);
        $this->linkToTransactions($reservations, $payments, $transactions);
    }

    /**
     * @return array<int, AddonReservation[]> keyed by add-on id
     */
    private function createReservations(array $data): array
    {
        $result = [];

        foreach (array_keys($data['addon_names'] ?? []) as $addonId) {
            $addon = Addon::find($addonId);

            if (! $addon) {
                continue;
            }

            $type = $data['addon_types'][$addonId] ?? '';
            $quantity = (int) ($data['addon_quantity'][$addonId] ?? 0);
            $nights = (int) ($data['addon_nights'][$addonId] ?? 1);
            $isQuantityBased = (bool) ($data['addon_is_quantity_based'][$addonId] ?? false);
            $dateFrom = $data['addon_date_from'][$addonId] ?? null;
            $dateTo = $data['addon_date_to'][$addonId] ?? null;
            $billing = $data['addon_billing_cycle'][$addonId] ?? 'per_day';
            $isSelected = $isQuantityBased ? $quantity > 0 : ! empty($data['addon_checkbox'][$addonId]);

            if ($billing === 'per_contract' && ! $isSelected) {
                continue;
            }

            if (! $this->hasCost($type, $billing, (float) ($data['addon_values'][$addonId] ?? 0), $quantity, $nights, $isQuantityBased)) {
                continue;
            }

            $values = $this->values($addon, $type, $billing, $quantity);

            if ($billing === 'per_day' && $dateFrom && $dateTo) {
                if (in_array($type, ['per_unit', 'flat_rate'])) {
                    $values['remaining_capacity'] = 0;
                }

                foreach (CarbonPeriod::create($dateFrom, $dateTo) as $day) {
                    $result[$addonId][] = AddonReservation::create([
                        'addon_id' => $addon->id,
                        'date_from' => $day->toDateString(),
                        'date_to' => $day->toDateString(),
                        'days' => $nights,
                    ] + $values);
                }

                continue;
            }

            if ($type === 'per_unit') {
                $values['remaining_capacity'] = max(0, (int) ($addon->capacity ?? 0) - 1);
                $values['days'] = Carbon::parse($data['date_from'])->diffInDays(Carbon::parse($data['date_to'])) + 1;
            }

            $result[$addonId][] = AddonReservation::create(['addon_id' => $addon->id] + $values);
        }

        return $result;
    }

    private function hasCost(string $type, string $billing, float $price, int $quantity, int $nights, bool $isQuantityBased): bool
    {
        $usesNights = $type === 'per_night'
            || ($billing === 'per_day' && in_array($type, ['per_item', 'flat_rate', 'per_unit']));

        return $price > 0
            && (! $usesNights || $nights > 0)
            && ($type !== 'per_item' || ! $isQuantityBased || $quantity > 0);
    }

    private function values(Addon $addon, string $type, string $billing, int $quantity): array
    {
        if ($type === 'per_night') {
            return ['quantity' => $addon->is_based_on_quantity ? $quantity : 1];
        }

        if ($type !== 'per_item') {
            return [];
        }

        if ($billing === 'per_contract' && ! $addon->is_based_on_quantity) {
            $quantity = 1;
        }

        $remaining = is_null($addon->quantity) ? null : max(0, (int) $addon->quantity - $quantity);

        // Items of a contract are taken out of the stock of the add-on.
        if ($billing === 'per_contract' && ! is_null($addon->quantity)) {
            $addon->update(['quantity' => $remaining]);
        }

        return ['quantity' => $quantity, 'remaining_quantity' => $remaining];
    }

    /**
     * @return array<int, AddonPayment> keyed by add-on id
     */
    private function createRefundablePayments(array $data, array &$reservations): array
    {
        $payments = [];

        foreach (array_keys($data['refundable_addon_names'] ?? []) as $addonId) {
            $price = (float) ($data['refundable_addon_prices'][$addonId] ?? 0);

            if ($price <= 0 || ! Addon::find($addonId)?->is_refundable) {
                continue;
            }

            $reservations[$addonId] ??= [AddonReservation::create(['addon_id' => $addonId])];

            $payments[$addonId] = AddonPayment::create([
                'addon_id' => $addonId,
                'addon_reservation_id' => $reservations[$addonId][0]->id,
                'total' => $price,
                'status' => 'unpaid',
            ]);
        }

        return $payments;
    }

    /**
     * Daily reservations follow the transaction of their day, the others the first transaction.
     */
    private function linkToTransactions(array $reservations, array $payments, Collection $transactions): void
    {
        $byDate = $transactions->keyBy(fn ($transaction) => $transaction->availability->date_from);

        foreach ($reservations as $addonId => $addonReservations) {
            $payment = $payments[$addonId] ?? null;

            foreach ($addonReservations as $reservation) {
                $transaction = $reservation->date_from ? $byDate->get($reservation->date_from) : $transactions->first();

                if (! $transaction) {
                    continue;
                }

                AddonTransaction::create([
                    'transaction_reservation_id' => $transaction->id,
                    'addon_id' => $addonId,
                    'addon_reservation_id' => $reservation->id,
                    'addon_payment_id' => $payment?->id,
                    'status' => 'unpaid',
                ]);

                // The payment belongs to the first linked reservation only.
                $payment = null;
            }
        }
    }
}
