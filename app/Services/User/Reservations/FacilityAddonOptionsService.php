<?php

namespace App\Services\User\Reservations;

use App\Models\Addon;
use App\Models\Facility;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Add-ons offered on the booking form of a facility.
 */
class FacilityAddonOptionsService
{
    private const PRICE_TYPES = ['per_unit', 'per_night', 'per_item'];

    /**
     * @param  string|null  $section  "shared" or "whole" when the form has both bookings
     */
    public function options(Facility $facility, ?string $section = null, ?int $attributeId = null): array
    {
        $attributeId ??= $facility->facilityAttributes->first()?->id;

        $addons = $facility->addons->filter(fn (Addon $addon) => $addon->is_available
            && in_array($addon->show, array_filter(['both', $section]), true)
            && ($addon->facility_attribute_id === null || (int) $addon->facility_attribute_id === $attributeId));

        $regular = $addons->filter(fn (Addon $addon) => ! $addon->is_refundable);
        $groups = $regular->groupBy(fn (Addon $addon) => in_array($addon->price_type, self::PRICE_TYPES, true)
            ? $addon->price_type
            : 'flat_rate');

        return [
            'regular' => $regular,
            'groups' => $groups,
            'refundable' => $addons->filter(fn (Addon $addon) => $addon->is_refundable && $addon->price_type === 'flat_rate'),
            'pageData' => $this->availability($regular) + [
                'perUnitAddons' => $this->ids($groups, 'per_unit'),
                'perNightAddons' => $this->ids($groups, 'per_night'),
                'perItemAddons' => $this->ids($groups, 'per_item'),
                'flatRateAddons' => $this->ids($groups, 'flat_rate'),
                'filteredAddons' => $regular->keyBy('id')->toArray(),
            ],
        ];
    }

    private function ids(Collection $groups, string $type): array
    {
        return $groups->get($type, collect())->pluck('id')->all();
    }

    /**
     * Dates and quantities that other reservations already take.
     */
    private function availability(Collection $addons): array
    {
        $reservations = DB::table('addons_reservations')
            ->whereIn('addon_id', $addons->pluck('id'))
            ->orderBy('id')
            ->get(['id', 'addon_id', 'date_from', 'date_to', 'remaining_quantity', 'remaining_capacity'])
            ->groupBy('addon_id');

        $unavailableDates = [];
        $perItemQuantityData = [];
        $perContractRemainingCapacity = [];

        foreach ($addons as $addon) {
            $rows = $reservations->get($addon->id, collect());
            $dated = $rows->whereNotNull('date_from')->whereNotNull('date_to');

            if ($addon->price_type === 'per_item') {
                $perItemQuantityData[$addon->id] = $this->columns($dated, ['date_from', 'date_to', 'remaining_quantity']);
                $unavailableDates[$addon->id] = array_filter(
                    $perItemQuantityData[$addon->id],
                    fn (array $row) => $row['remaining_quantity'] === 0,
                );
            } else {
                $unavailableDates[$addon->id] = $this->columns(
                    $dated->filter(fn ($row) => $row->remaining_capacity === 0),
                    ['date_from', 'date_to'],
                );
            }

            if ($addon->billing_cycle === 'per_contract') {
                $last = $rows->whereNull('date_from')->whereNull('date_to')->last();
                $perContractRemainingCapacity[$addon->id] = $last ? (int) $last->remaining_capacity : null;
            }
        }

        return compact('unavailableDates', 'perItemQuantityData', 'perContractRemainingCapacity');
    }

    private function columns(Collection $rows, array $columns): array
    {
        return $rows->map(fn ($row) => collect((array) $row)->only($columns)->all())->values()->all();
    }
}
