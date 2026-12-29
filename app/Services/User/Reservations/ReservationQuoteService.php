<?php

namespace App\Services\User\Reservations;

use App\Models\Addon;
use App\Models\Facility;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Turns the booking form into the "reservation_data" kept in the session until the reservation is placed.
 */
class ReservationQuoteService
{
    private const ADDON_FIELDS = [
        'addon_values', 'addon_names', 'addon_types', 'addon_capacity', 'addon_is_quantity_based',
        'addon_billing_cycle', 'addon_quantity', 'addon_checkbox', 'addon_date_from', 'addon_date_to',
        'addon_selected_dates', 'addon_nights', 'refundable_addon_ids', 'refundable_addon_names',
        'refundable_addon_prices',
    ];

    public function __construct(private TrustedBookingInput $trusted) {}

    /**
     * Returns null when the booking type of the form is not valid for the facility.
     */
    public function quote(Request $request, Facility $facility): ?array
    {
        $this->trusted->apply($request, $facility);
        $isShared = $request->input('booking_type') === 'shared';
        $isWhole = $request->input('booking_type') === 'whole';

        return match (true) {
            $facility->facility_type === 'individual' => $this->individual($request, $facility),
            $facility->facility_type === 'whole_place' => $this->wholePlace($request, $facility),
            $facility->isBookedByRoom() && $isShared => $this->sharedRoom($request, $facility),
            $facility->isBookedByRoom() && $isWhole => $this->wholeRoom($request, $facility),
            $facility->isBookedByCapacity() && $isShared => $this->sharedCapacity($request, $facility),
            $facility->isBookedByCapacity() && $isWhole => $this->wholeCapacity($request, $facility),
            default => null,
        };
    }

    private function individual(Request $request, Facility $facility): array
    {
        $room = $facility->facilityAttributes->first(fn ($attribute) => $attribute->capacity > 0);
        $days = $this->days($request->date_from, $request->date_to);

        [$initialPrice, $internalDiscountIds] = $this->internalQuantities($request, $facility, 1);
        $discountPriceId = null;

        if ($request->selected_price) {
            $price = $facility->prices->find($request->price_id);

            // A price "based on days" already covers its whole period.
            $initialPrice += (float) $request->selected_price * ($price?->is_based_on_days ? ($days ? 1 : 0) : ($days ?? 1));
            $discountPriceId = $price?->is_this_a_discount ? $price->id : null;
        }

        $addonsTotal = $this->individualAddonsTotal($request);
        $refundableTotal = AddonPricing::refundableTotal($request->input('refundable_addon_prices') ?? []);
        $subtotal = $initialPrice + $addonsTotal;

        return $this->facilityData($facility) + [
            'facility_attributes_name' => $room->room_name ?? null,
            'facility_attribute_id' => $request->facility_attribute_id,
            'initial_price' => $initialPrice,
            'addon_total' => $addonsTotal,
            'refundable_total' => $refundableTotal,
            'subtotal' => $subtotal,
            'total_price' => $subtotal + $refundableTotal,
            'facility_type' => $facility->facility_type,
            'date_from' => $request->date_from,
            'date_to' => $request->date_to,
            'room_name' => $request->room_name,
            'room_capacity' => $request->room_capacity,
        ] + $this->selectedPrices($request, $discountPriceId, $internalDiscountIds)
          + collect([
              'addon_values', 'addon_names', 'addon_types', 'addon_quantity', 'addon_nights', 'addon_date_from',
              'addon_date_to', 'addon_is_quantity_based', 'addon_billing_cycle', 'addon_checkbox',
              'refundable_addon_prices', 'refundable_addon_names',
          ])->mapWithKeys(fn ($field) => [$field => $request->input($field) ?? []])->all();
    }

    private function wholePlace(Request $request, Facility $facility): array
    {
        $clientTypePrice = (float) $request->client_type;
        $price = $facility->prices()->where('price_type', 'whole')->where('value', $clientTypePrice)->first();

        $hasDayBasedPricing = $facility->prices->contains('is_based_on_days', true);
        $days = $this->days($request->date_from, $request->date_to) ?? 1;
        $initialPrice = $hasDayBasedPricing ? $clientTypePrice : $clientTypePrice * $days;

        $addons = $this->wholePlaceAddons($request);
        $addonsTotal = (float) array_sum(array_column($addons, 'calculated_price'));

        $refundables = collect($request->input('refundable_addon_ids', []))->map(function ($id) use ($request) {
            $price = (float) $request->input("refundable_addon_prices.$id", 0);

            return [
                'addon_id' => (string) $id,
                'addon_name' => $request->input("refundable_addon_names.$id", ''),
                'addon_type' => 'flat_rate',
                'base_price' => $price,
                'billing_cycle' => 'per_contract',
                'calculated_price' => $price,
                'is_refundable' => true,
            ];
        })->values()->all();
        $refundableTotal = (float) array_sum(array_column($refundables, 'base_price'));

        $subtotal = $initialPrice + $addonsTotal;

        return $this->facilityData($facility) + [
            'subtotal' => $subtotal,
            'refundable_total' => $refundableTotal,
            'total_price' => $subtotal + $refundableTotal,
            'facility_type' => $facility->facility_type,
            'facility_attribute_id' => $facility->wholePlaceAttribute()?->id,
            'date_from' => $request->date_from,
            'date_to' => $request->date_to,
            'time_start' => $request->time_start,
            'time_end' => $request->time_end,
            'price' => $clientTypePrice,
            'price_id' => $price?->id,
            'discount_price_id' => $price?->is_this_a_discount ? $price->id : null,
            'number_of_days' => $days,
            'is_based_on_days' => $hasDayBasedPricing,
            'initial_price' => $initialPrice,
            'addons' => $addons,
            'addons_total' => $addonsTotal,
            'refundable_addons' => $refundables,
            'refundable_addons_total' => $refundableTotal,
        ];
    }

    private function sharedRoom(Request $request, Facility $facility): array
    {
        $sex = $request->user()->sex;
        $room = $facility->facilityAttributes->first(fn ($attribute) => $attribute->capacity > 0
            && in_array($attribute->sex_restriction, [null, 'all', $sex], true));

        $days = $this->days($request->date_from, $request->date_to) ?? 1;
        [$initialPrice, $internalDiscountIds] = $this->internalQuantities($request, $facility, $days);
        $discountPriceId = null;

        if ($request->selected_price) {
            $price = $facility->prices->find($request->price_id);
            $initialPrice += (float) $request->selected_price * $days;
            $discountPriceId = $price?->is_this_a_discount ? $price->id : null;
        }

        $addons = $request->input('shared_addons', []);

        return $this->facilityData($facility) + [
            'facility_attributes_name' => $request->shared_room_name ?? $room?->room_name,
            'facility_attribute_id' => $room?->id,
            'facility_type' => 'both',
            'booking_type' => 'shared',
            'date_from' => $request->date_from,
            'date_to' => $request->date_to,
            'room_name' => $request->shared_room_name,
            'room_capacity' => $request->shared_room_capacity,
        ] + $this->selectedPrices($request, $discountPriceId, $internalDiscountIds)
          + ['shared_addons' => $this->addonFields($addons)]
          + $this->roomTotals($initialPrice, $addons);
    }

    private function wholeRoom(Request $request, Facility $facility): array
    {
        $room = $facility->facilityAttributes->find($request->input('selected_room'));
        $price = $request->selected_whole_price ? $facility->prices->find($request->whole_price_id) : null;
        $initialPrice = (float) $request->selected_whole_price
            * ($this->days($request->whole_date_from, $request->whole_date_to) ?? 1);

        $addons = $request->input('whole_addons', []);

        return $this->facilityData($facility) + [
            'facility_attributes_name' => $room?->room_name,
            'facility_attribute_id' => $room?->id,
            'facility_type' => 'both',
            'booking_type' => 'whole',
            'date_from' => $request->whole_date_from,
            'date_to' => $request->whole_date_to,
            'room_name' => $request->room_name ?? $room?->room_name,
            'room_capacity' => $request->room_capacity ?? $room?->capacity,
            'selected_room_id' => $request->input('selected_room'),
            'selected_whole_price' => $request->selected_whole_price,
            'whole_price_id' => $request->whole_price_id,
            'discount_price_id' => $price?->is_this_a_discount ? $price->id : null,
            'whole_addons' => $this->addonFields($addons),
        ] + $this->roomTotals($initialPrice, $addons);
    }

    private function sharedCapacity(Request $request, Facility $facility): array
    {
        $attribute = $facility->facilityAttributes->first(fn ($attribute) => $attribute->whole_capacity > 0
            && in_array($attribute->sex_restriction, [null, $request->user()->sex], true));

        $days = $this->days($request->date_from, $request->date_to) ?? 1;
        [$initialPrice, $internalDiscountIds] = $this->internalQuantities($request, $facility, $days);
        $discountPriceId = null;

        if ($request->selected_price && $price = $facility->prices->find($request->price_id)) {
            $initialPrice += (float) $request->selected_price * $days;
            $discountPriceId = $price->is_this_a_discount ? $request->price_id : null;
        }

        return $this->facilityData($facility) + [
            'facility_attribute_id' => $attribute?->id,
            'facility_type' => 'both',
            'booking_type' => 'shared',
            'date_from' => $request->date_from,
            'date_to' => $request->date_to,
        ] + $this->selectedPrices($request, $discountPriceId, $internalDiscountIds)
          + $this->capacityTotals($initialPrice, $request->input('shared_addons', []));
    }

    private function wholeCapacity(Request $request, Facility $facility): array
    {
        $price = $request->whole_client_type
            ? $facility->prices()->where('value', $request->whole_client_type)->first()
            : null;
        $initialPrice = (float) $request->whole_client_type
            * ($this->days($request->whole_date_from, $request->whole_date_to) ?? 1);
        $discountPriceId = $price?->is_this_a_discount ? $price->id : null;

        return $this->facilityData($facility) + [
            'facility_attribute_id' => $facility->wholePlaceAttribute()?->id,
            'facility_type' => 'both',
            'booking_type' => 'whole',
            'date_from' => $request->whole_date_from,
            'date_to' => $request->whole_date_to,
            'time_start' => $request->whole_time_start,
            'time_end' => $request->whole_time_end,
            'whole_price_id' => $request->whole_price_id,
            'discount_price_id' => $discountPriceId,
            'requires_discount_proof' => $discountPriceId !== null,
        ] + $this->capacityTotals($initialPrice, $request->input('whole_addons', []));
    }

    private function facilityData(Facility $facility): array
    {
        return [
            'facility_id' => $facility->id,
            'facility_name' => $facility->name,
            'facility_slug' => $facility->slug,
        ];
    }

    private function selectedPrices(Request $request, $discountPriceId, array $internalDiscountIds): array
    {
        return [
            'selected_price' => $request->selected_price,
            'price_id' => $request->price_id,
            'requires_discount_proof' => $discountPriceId !== null || $internalDiscountIds !== [],
            'discount_price_id' => $discountPriceId,
            'internal_discount_price_ids' => $internalDiscountIds,
            'internal_quantity' => $request->internal_quantity ?? [],
            'price_values' => $request->price_values ?? [],
            'price_names' => $request->price_names ?? [],
        ];
    }

    /**
     * Total of the prices that are booked with a quantity, and which of them are discounted.
     */
    private function internalQuantities(Request $request, Facility $facility, int $days): array
    {
        $total = 0.0;
        $discountIds = [];

        foreach ($request->internal_quantity ?? [] as $priceId => $quantity) {
            $price = $facility->prices->find($priceId);

            if (! $price || $quantity <= 0) {
                continue;
            }

            $total += $price->value * (int) $quantity * $days;

            if ($price->is_this_a_discount) {
                $discountIds[] = $priceId;
            }
        }

        return [$total, $discountIds];
    }

    private function addonFields(array $addons): array
    {
        return collect(self::ADDON_FIELDS)->mapWithKeys(fn ($field) => [$field => $addons[$field] ?? []])->all();
    }

    private function roomTotals(float $initialPrice, array $addons): array
    {
        $addonsTotal = 0.0;

        foreach ($addons['addon_values'] ?? [] as $id => $basePrice) {
            $isQuantityBased = (int) ($addons['addon_is_quantity_based'][$id] ?? 0) === 1;
            $quantity = (int) ($addons['addon_quantity'][$id] ?? 0);
            $isSelected = $isQuantityBased ? $quantity > 0 : array_key_exists($id, $addons['addon_checkbox'] ?? []);

            if ($isSelected) {
                $nights = (int) ($addons['addon_nights'][$id] ?? 0);
                $addonsTotal += AddonPricing::line(
                    $addons['addon_types'][$id] ?? null,
                    $addons['addon_billing_cycle'][$id] ?? null,
                    (float) $basePrice,
                    $quantity,
                    $nights > 0 ? $nights : 1,
                    $isQuantityBased,
                    fixedRateUsesQuantity: true,
                );
            }
        }

        $refundableTotal = AddonPricing::refundableTotal($addons['refundable_addon_prices'] ?? []);
        $subtotal = $initialPrice + $addonsTotal;

        return [
            'initial_price' => $initialPrice,
            'addons_total' => $addonsTotal,
            'refundable_total' => $refundableTotal,
            'subtotal' => $subtotal,
            'total_price' => $subtotal + $refundableTotal,
        ];
    }

    private function capacityTotals(float $initialPrice, array $addons): array
    {
        $breakdown = $this->capacityAddons($addons);
        $addonsTotal = (float) array_sum(array_column($breakdown, 'line_total'));

        $refundables = array_map(fn ($id) => [
            'addon_id' => $id,
            'name' => $addons['refundable_addon_names'][$id] ?? 'Refundable #' . $id,
            'price' => (float) ($addons['refundable_addon_prices'][$id] ?? 0),
        ], array_values($addons['refundable_addon_ids'] ?? []));
        $refundableTotal = (float) array_sum(array_column($refundables, 'price'));

        $subtotal = $initialPrice + $addonsTotal;

        return [
            'initial_price' => $initialPrice,
            'addons_total' => $addonsTotal,
            'addons_breakdown' => $breakdown,
            'refundable_total' => $refundableTotal,
            'refundable_addons' => $refundables,
            'subtotal' => $subtotal,
            'total_price' => $subtotal + $refundableTotal,
        ];
    }

    private function capacityAddons(array $addons): array
    {
        $breakdown = [];

        foreach ($addons['addon_values'] ?? [] as $id => $basePrice) {
            $isQuantityBased = (int) ($addons['addon_is_quantity_based'][$id] ?? 0) === 1;
            $quantity = max(0, (int) ($addons['addon_quantity'][$id] ?? 0));
            $nights = max(0, (int) ($addons['addon_nights'][$id] ?? 0));

            if ($isQuantityBased ? $quantity <= 0 : ! array_key_exists($id, $addons['addon_checkbox'] ?? [])) {
                continue;
            }

            $type = $addons['addon_types'][$id] ?? null;
            $billingCycle = $addons['addon_billing_cycle'][$id] ?? null;

            $breakdown[] = [
                'addon_id' => $id,
                'name' => $addons['addon_names'][$id] ?? 'Addon #' . $id,
                'price_type' => $type,
                'billing_cycle' => $billingCycle,
                'is_quantity' => $isQuantityBased ? 1 : 0,
                'quantity' => $quantity,
                'days_or_nights' => $nights,
                'base_price' => (float) $basePrice,
                'line_total' => AddonPricing::line($type, $billingCycle, (float) $basePrice, $quantity, $nights, $isQuantityBased),
                'date_from' => $addons['addon_date_from'][$id] ?? null,
                'date_to' => $addons['addon_date_to'][$id] ?? null,
                'selected_dates' => $addons['addon_selected_dates'][$id] ?? null,
            ];
        }

        return $breakdown;
    }

    private function wholePlaceAddons(Request $request): array
    {
        $addons = [];

        foreach ($request->input('addon_values', []) as $id => $basePrice) {
            $isQuantityBased = (int) $request->input("addon_is_quantity_based.$id", 0);
            $billingCycle = $request->input("addon_billing_cycle.$id", 'per_day');
            $quantity = (int) $request->input("addon_quantity.$id", 0);
            $nights = (int) $request->input("addon_nights.$id", 0);
            $dateFrom = $request->input("addon_date_from.$id");
            $dateTo = $request->input("addon_date_to.$id");
            $selectedDates = $request->input("addon_selected_dates.$id");
            $type = $request->input("addon_types.$id");

            $isSelected = $isQuantityBased === 1 ? $quantity > 0 : (int) $request->input("addon_checkbox.$id", 0) === 1;

            if (! $isSelected || ($billingCycle === 'per_day' && (empty($dateFrom) || empty($dateTo)))) {
                continue;
            }

            $addons[] = [
                'addon_id' => (string) $id,
                'addon_name' => $request->input("addon_names.$id") ?? '',
                'addon_type' => $type,
                'base_price' => (float) $basePrice,
                'quantity' => $quantity,
                'nights' => $nights,
                'is_quantity_based' => $isQuantityBased,
                'billing_cycle' => $billingCycle,
                'capacity' => (int) $request->input("addon_capacity.$id", 0),
                'calculated_price' => AddonPricing::line(
                    $type,
                    $billingCycle,
                    (float) $basePrice,
                    $quantity,
                    $nights,
                    $isQuantityBased === 1,
                    fixedRateUsesQuantity: $billingCycle !== 'per_day',
                ),
                'is_refundable' => false,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'selected_dates' => $selectedDates ? json_decode($selectedDates, true) : [],
            ];
        }

        return $addons;
    }

    private function individualAddonsTotal(Request $request): float
    {
        $total = 0.0;
        $values = $request->input('addon_values') ?? [];
        $existingIds = Addon::whereIn('id', array_keys($values))->pluck('id')->flip();

        foreach ($values as $id => $basePrice) {
            $isQuantityBased = (bool) $request->input("addon_is_quantity_based.$id", false);
            $billingCycle = $request->input("addon_billing_cycle.$id") ?? 'per_contract';
            $quantity = (int) $request->input("addon_quantity.$id", 0);
            $isSelected = $isQuantityBased ? $quantity > 0 : ! empty($request->input("addon_checkbox.$id"));

            if (! $existingIds->has($id) || ($billingCycle === 'per_contract' && ! $isSelected)) {
                continue;
            }

            $total += AddonPricing::line(
                $request->input("addon_types.$id"),
                $billingCycle,
                (float) $basePrice,
                $quantity,
                (int) ($request->input("addon_nights.$id") ?? 1),
                $isQuantityBased,
            );
        }

        return $total;
    }

    /**
     * Length of a stay, both dates included. Null when a date is missing.
     */
    private function days($from, $to): ?int
    {
        return $from && $to ? (int) Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1 : null;
    }
}
