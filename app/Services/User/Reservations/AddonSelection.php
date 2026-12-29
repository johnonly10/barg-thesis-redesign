<?php

namespace App\Services\User\Reservations;

use Carbon\CarbonPeriod;

/**
 * One add-on chosen by the customer.
 */
final readonly class AddonSelection
{
    public function __construct(
        public int $addonId,
        public ?string $type,
        public ?string $billingCycle,
        public bool $isQuantityBased,
        public int $quantity,
        public int $nights,
        public mixed $dateFrom,
        public mixed $dateTo,
    ) {}

    /**
     * Read the add-ons of a room booking, which keeps the fields as the form submits them.
     *
     * @return self[]
     */
    public static function fromForm(array $fields, $defaultDateFrom, $defaultDateTo): array
    {
        $selections = [];

        foreach (array_keys($fields['addon_values'] ?? []) as $id) {
            $isQuantityBased = ($fields['addon_is_quantity_based'][$id] ?? 0) == 1;
            $quantity = $isQuantityBased
                ? (int) ($fields['addon_quantity'][$id] ?? 0)
                : (isset($fields['addon_checkbox'][$id]) ? 1 : 0);

            if ($quantity <= 0) {
                continue;
            }

            $selections[] = new self(
                addonId: (int) $id,
                type: $fields['addon_types'][$id] ?? null,
                billingCycle: $fields['addon_billing_cycle'][$id] ?? null,
                isQuantityBased: $isQuantityBased,
                quantity: $quantity,
                nights: (int) ($fields['addon_nights'][$id] ?? 0),
                dateFrom: $fields['addon_date_from'][$id] ?? $defaultDateFrom,
                dateTo: $fields['addon_date_to'][$id] ?? $defaultDateTo,
            );
        }

        return $selections;
    }

    /**
     * Refundable prices of a room booking, keyed by add-on id.
     */
    public static function refundablesFromForm(array $fields): array
    {
        return collect($fields['refundable_addon_ids'] ?? [])
            ->mapWithKeys(fn ($id) => [$id => $fields['refundable_addon_prices'][$id] ?? 0])
            ->all();
    }

    public function isPerDay(): bool
    {
        return $this->billingCycle === 'per_day';
    }

    /**
     * @return string[]
     */
    public function dates(): array
    {
        if (empty($this->dateFrom) || empty($this->dateTo)) {
            return [];
        }

        return array_map(
            fn ($day) => $day->toDateString(),
            CarbonPeriod::create($this->dateFrom, $this->dateTo)->toArray()
        );
    }
}
