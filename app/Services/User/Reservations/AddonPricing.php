<?php

namespace App\Services\User\Reservations;

/**
 * Price of one add-on line, shared by all facility types.
 */
class AddonPricing
{
    /**
     * @param  bool  $fixedRateUsesQuantity  whether "flat rate" and "per unit" add-ons are multiplied by the quantity
     */
    public static function line(
        ?string $type,
        ?string $billingCycle,
        float $basePrice,
        int $quantity,
        int $nights,
        bool $isQuantityBased,
        bool $fixedRateUsesQuantity = false,
    ): float {
        $price = $billingCycle === 'per_day' ? $basePrice * $nights : $basePrice;
        $usesQuantity = in_array($type, ['per_item', 'per_night']) || $fixedRateUsesQuantity;

        return $isQuantityBased && $usesQuantity ? $price * $quantity : $price;
    }

    public static function refundableTotal(array $prices): float
    {
        return (float) array_sum(array_map('floatval', $prices));
    }
}
