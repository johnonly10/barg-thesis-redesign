<?php

namespace App\Services\User\Reservations;

use App\Models\Addon;
use App\Models\Facility;
use App\Models\Price;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * The booking form sends rates and add-on prices back in hidden fields, which a visitor can change.
 * This replaces them with the values of the database before anything is calculated.
 */
class TrustedBookingInput
{
    private const ADDON_VALUES = [
        'addon_values' => 'base_price',
        'addon_names' => 'name',
        'addon_types' => 'price_type',
        'addon_capacity' => 'capacity',
        'addon_is_quantity_based' => 'is_based_on_quantity',
        'addon_billing_cycle' => 'billing_cycle',
    ];

    private const ADDON_CHOICES = [
        'addon_quantity', 'addon_checkbox', 'addon_date_from', 'addon_date_to', 'addon_selected_dates', 'addon_nights',
    ];

    public function apply(Request $request, Facility $facility): void
    {
        // A plain collection, because only() of a model collection drops the ids.
        $addons = $facility->addons->where('is_available', true)->keyBy('id')->toBase();
        $sections = collect(['shared_addons', 'whole_addons'])
            ->filter(fn ($section) => is_array($request->input($section)))
            ->mapWithKeys(fn ($section) => [$section => $this->addonFields($request->input($section), $addons, $section === 'whole_addons'
                ? $this->days($request->input('whole_date_from'), $request->input('whole_date_to'))
                : $this->days($request->input('date_from'), $request->input('date_to')))]);

        $request->merge($this->rates($request, $facility) + $sections->all() + $this->addonFields($request->all(), $addons));
    }

    private function rates(Request $request, Facility $facility): array
    {
        $rates = [
            'selected_price' => $request->filled('selected_price')
                ? $this->rate($facility, 'selected_price', 'price_id', $request)->value : null,
            'selected_whole_price' => $request->filled('selected_whole_price')
                ? $this->rate($facility, 'selected_whole_price', 'whole_price_id', $request)->value : null,
        ];

        foreach (['client_type', 'whole_client_type'] as $field) {
            if ($request->filled($field)) {
                $rates[$field] = $this->rate($facility, $field, null, $request)->value;
            }
        }

        if (! $facility->facilityAttributes->contains('id', $request->input('facility_attribute_id'))) {
            $rates['facility_attribute_id'] = $facility->facilityAttributes
                ->first(fn ($attribute) => $attribute->capacity > 0 || $attribute->whole_capacity > 0)?->id;
        }

        return $rates;
    }

    /** The chosen rate by its id. A list that sends only the amount has to send one of the rates of the facility. */
    private function rate(Facility $facility, string $field, ?string $idField, Request $request): Price
    {
        $price = $idField && $request->filled($idField)
            ? $facility->prices->find($request->input($idField))
            : $facility->prices->first(fn (Price $price) => (float) $price->value === (float) $request->input($field));

        return $price ?? $this->refuse($field, 'Please select a rate of this facility.');
    }

    /** @param  int|null  $stayDays  charged for a daily add-on without its own dates, as it is then reserved for the whole stay */
    private function addonFields(array $input, Collection $addons, ?int $stayDays = null): array
    {
        $fields = [];
        $sent = $addons->only(array_keys((array) ($input['addon_values'] ?? [])));

        foreach (self::ADDON_VALUES as $field => $column) {
            if (isset($input[$field])) {
                $fields[$field] = $sent->map(fn (Addon $addon) => $column === 'is_based_on_quantity'
                    ? (int) $addon->$column
                    : ($addon->$column ?? 0))->all();
            }
        }

        foreach (self::ADDON_CHOICES as $field) {
            if (isset($input[$field])) {
                $fields[$field] = array_intersect_key((array) $input[$field], $sent->all());
            }
        }

        foreach ($fields['addon_quantity'] ?? [] as $id => $quantity) {
            $fields['addon_quantity'][$id] = max(0, (int) $quantity);
        }

        foreach ($fields['addon_nights'] ?? [] as $id => $nights) {
            $fields['addon_nights'][$id] = $this->days($fields['addon_date_from'][$id] ?? null, $fields['addon_date_to'][$id] ?? null)
                ?? ($sent[$id]->billing_cycle === 'per_day' ? $stayDays : null)
                ?? max(0, (int) $nights);
        }

        if (isset($input['refundable_addon_ids']) || isset($input['refundable_addon_prices'])) {
            $deposits = $addons->where('is_refundable', true)->only((array) ($input['refundable_addon_ids'] ?? array_keys($input['refundable_addon_prices'])));

            $fields['refundable_addon_ids'] = $deposits->keys()->all();
            $fields['refundable_addon_names'] = $deposits->map->name->all();
            $fields['refundable_addon_prices'] = $deposits->map->base_price->all();
        }

        return $fields;
    }

    private function days($from, $to): ?int
    {
        if (! $from || ! $to || ! strtotime($from) || ! strtotime($to)) {
            return null;
        }

        return max(1, (int) Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1);
    }

    private function refuse(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
