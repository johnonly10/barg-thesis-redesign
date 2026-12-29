<?php

namespace App\Services\User\Reservations;

use App\Models\Addon;
use App\Models\AddonPayment;
use App\Models\AddonReservation;
use App\Models\AddonTransaction;
use App\Models\TransactionReservation;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Reserves the add-ons of a booking and links them to its transactions.
 */
class AddonReservationService
{
    /**
     * @param  Collection<int, TransactionReservation>  $transactions
     * @param  AddonSelection[]  $selections
     * @param  array  $refundables  price keyed by add-on id
     */
    public function reserve(Collection $transactions, array $selections, array $refundables, $dateFrom, $dateTo): void
    {
        $stayDays = $dateFrom && $dateTo ? (int) Carbon::parse($dateFrom)->diffInDays(Carbon::parse($dateTo)) + 1 : 0;
        $firstTransaction = $transactions->sortBy(fn ($transaction) => $transaction->availability->date_from)->first();
        $reserved = [];

        foreach ($selections as $selection) {
            if ($addon = Addon::lockForUpdate()->find($selection->addonId)) {
                $reserved[] = [$selection, $this->createReservations($addon, $selection, $stayDays)];
            }
        }

        foreach ($reserved as [$selection, $reservations]) {
            $selection->isPerDay()
                ? $this->linkPerDay($transactions, $reservations)
                : $this->link($firstTransaction, $reservations[0]);
        }

        foreach ($refundables as $addonId => $price) {
            $addon = Addon::lockForUpdate()->find($addonId);

            if ($addon?->is_refundable) {
                $this->reserveRefundable($addon, $price, $firstTransaction);
            }
        }
    }

    /**
     * @return AddonReservation[] one per day, or a single one for the whole contract
     */
    private function createReservations(Addon $addon, AddonSelection $selection, int $stayDays): array
    {
        if (! $selection->isPerDay()) {
            return [$this->create($addon, $this->contractValues($addon, $selection, $stayDays))];
        }

        return array_map(fn (string $day) => $this->create($addon, [
            'date_from' => $day,
            'date_to' => $day,
        ] + $this->dailyValues($addon, $selection, $day)), $selection->dates());
    }

    private function dailyValues(Addon $addon, AddonSelection $selection, string $day): array
    {
        $days = max(0, $selection->nights);

        return match ($selection->type) {
            'per_unit', 'flat_rate' => ['remaining_capacity' => 0, 'days' => $days],
            'per_night' => [
                'quantity' => $selection->isQuantityBased ? max(1, $selection->quantity) : 1,
                'days' => $days ?: count($selection->dates()),
            ],
            'per_item' => [
                'quantity' => $quantity = $this->itemQuantity($addon, $selection),
                'remaining_quantity' => $this->remainingQuantity($addon, $quantity + $this->reservedOn($addon, $day)),
                'days' => $days,
            ],
            default => [],
        };
    }

    private function contractValues(Addon $addon, AddonSelection $selection, int $stayDays): array
    {
        if ($selection->type === 'per_item') {
            $quantity = $this->itemQuantity($addon, $selection);
            $remaining = $this->remainingQuantity($addon, $quantity);

            // Items of a contract are taken out of the stock of the add-on.
            if (! is_null($addon->quantity)) {
                $addon->update(['quantity' => $remaining]);
            }

            return ['quantity' => $quantity, 'remaining_quantity' => $remaining];
        }

        return match ($selection->type) {
            'per_unit' => ['remaining_capacity' => max(0, (int) $addon->capacity - 1), 'days' => $stayDays],
            'per_night' => ['quantity' => $selection->isQuantityBased ? max(1, $selection->quantity) : 1],
            default => [],
        };
    }

    private function itemQuantity(Addon $addon, AddonSelection $selection): int
    {
        return $addon->is_based_on_quantity ? max(1, $selection->quantity) : 1;
    }

    private function remainingQuantity(Addon $addon, int $taken): ?int
    {
        return is_null($addon->quantity) ? null : max(0, (int) $addon->quantity - $taken);
    }

    private function reservedOn(Addon $addon, string $day): int
    {
        return (int) AddonReservation::where('addon_id', $addon->id)
            ->whereDate('date_from', $day)
            ->whereDate('date_to', $day)
            ->sum('quantity');
    }

    private function reserveRefundable(Addon $addon, $price, ?TransactionReservation $transaction): void
    {
        $reservation = $this->create($addon);
        $payment = AddonPayment::create([
            'addon_id' => $addon->id,
            'addon_reservation_id' => $reservation->id,
            'total' => $price,
            'status' => 'unpaid',
        ]);

        $this->link($transaction, $reservation, $payment);
    }

    /**
     * @param  AddonReservation[]  $reservations
     */
    private function linkPerDay(Collection $transactions, array $reservations): void
    {
        $byDate = collect($reservations)->keyBy('date_from');

        foreach ($transactions as $transaction) {
            $availability = $transaction->availability;
            $reservation = $byDate->get($availability->date_from);

            if ($reservation && $reservation->date_to === $availability->date_to) {
                $this->link($transaction, $reservation);
            }
        }
    }

    private function link(?TransactionReservation $transaction, AddonReservation $reservation, ?AddonPayment $payment = null): void
    {
        if (! $transaction) {
            return;
        }

        AddonTransaction::create([
            'transaction_reservation_id' => $transaction->id,
            'addon_id' => $reservation->addon_id,
            'addon_reservation_id' => $reservation->id,
            'addon_payment_id' => $payment?->id,
            'status' => 'unpaid',
        ]);
    }

    private function create(Addon $addon, array $values = []): AddonReservation
    {
        return AddonReservation::create(['addon_id' => $addon->id] + $values);
    }
}
