<?php

namespace App\Services\User\Reservations;

use App\Models\Facility;
use Carbon\Carbon;
use Illuminate\Support\Arr;

/**
 * Lines of the "Reservation Summary" on the checkout page, in one form for all facility types.
 */
class ReservationReceiptService
{
    /**
     * @param  array  $data  the quoted reservation (ReservationQuoteService)
     * @param  array  $summary  result of ReservationSummaryService::summarize()
     * @return array{rows: array<string, string>, addons: array, addonsTotal: float, subtotal: float, refundables: array, refundableTotal: float, total: float}
     */
    public function build(Facility $facility, array $data, array $summary): array
    {
        $receipt = match (true) {
            $facility->facility_type === 'individual' => $this->individual($data, $summary),
            $facility->facility_type === 'whole_place' => $this->wholePlace($data),
            $facility->isBookedByRoom() => $this->room($data),
            default => $this->capacity($facility, $data, $summary),
        };

        $receipt['rows'] = ['Facility' => $facility->name]
            + array_filter($receipt['rows'], fn ($value) => $value !== null)
            + ['Initial Price' => self::peso($data['initial_price'] ?? 0)];

        return $receipt + [
            'addonsTotal' => array_sum(array_column($receipt['addons'], 'total')),
            'subtotal' => (float) ($data['subtotal'] ?? 0),
            'refundableTotal' => (float) ($data['refundable_total'] ?? 0),
            'total' => (float) ($data['total_price'] ?? 0),
        ];
    }

    public static function peso($amount): string
    {
        return '₱' . number_format((float) $amount, 2);
    }

    private function individual(array $data, array $summary): array
    {
        $selected = $summary['selectedPriceDetails'];
        $lines = collect($data['addon_names'] ?? [])->map(function ($name, $id) use ($data) {
            $line = $this->fields($data, $id) + ['name' => $name];
            // Without a quantity only "per item" add-ons are free.
            $quantity = $line['type'] === 'per_item' ? $line['quantity'] : ($line['quantity'] ?: 1);
            $isSelected = $line['billing_cycle'] !== 'per_contract'
                || ($line['is_quantity_based'] ? $line['quantity'] > 0 : ! empty($data['addon_checkbox'][$id]));

            return $isSelected ? $line + ['total' => AddonPricing::line(
                $line['type'], $line['billing_cycle'], $line['base_price'], $quantity, $line['nights'],
                $line['is_quantity_based'], fixedRateUsesQuantity: true,
            )] : null;
        });

        return [
            'rows' => ['Room Name' => $data['room_name'] ?? '']
                + ($selected ? [$selected['name'] => self::peso($selected['price'])] : [])
                + ['Date From' => $this->date($data['date_from'] ?? null), 'Date To' => $this->date($data['date_to'] ?? null)],
            'addons' => $this->addonLines($lines),
            'refundables' => $this->refundables($data),
        ];
    }

    private function wholePlace(array $data): array
    {
        return [
            'rows' => [
                'Date From' => $this->date($data['date_from'] ?? now()),
                'Date To' => $this->date($data['date_to'] ?? now()),
                'Start Time to End Time' => $this->times($data['time_start'] ?? null, $data['time_end'] ?? null, ' to '),
            ],
            'addons' => $this->addonLines(collect($data['addons'] ?? [])->map(fn ($addon) => $addon + [
                'name' => $addon['addon_name'],
                'type' => $addon['addon_type'],
                'total' => $addon['calculated_price'],
            ])),
            'refundables' => collect($data['refundable_addons'] ?? [])
                ->map(fn ($addon) => ['name' => $addon['addon_name'], 'total' => $addon['calculated_price']])->all(),
        ];
    }

    private function room(array $data): array
    {
        $addons = $data[$data['booking_type'] . '_addons'] ?? [];
        $lines = collect($addons['addon_names'] ?? [])->map(function ($name, $id) use ($addons) {
            $line = $this->fields($addons, $id) + ['name' => $name];

            return $line['quantity'] > 0 || isset($addons['addon_checkbox'][$id])
                ? $line + ['total' => $line['base_price']
                    * ($line['is_quantity_based'] && $line['quantity'] > 0 ? $line['quantity'] : 1)
                    * ($line['billing_cycle'] === 'per_day' ? max(1, $line['nights']) : 1)]
                : null;
        });

        return [
            'rows' => [
                'Booking Type' => ucfirst($data['booking_type']),
                'Room Name' => $data['room_name'] ?? 'N/A',
                'Room Capacity' => $data['room_capacity'] ?? 'N/A',
                'Date From' => $this->date($data['date_from'] ?? null) ?? 'N/A',
                'Date To' => $this->date($data['date_to'] ?? null) ?? 'N/A',
            ],
            'addons' => $this->addonLines($lines),
            'addonsTotal' => (float) ($data['addons_total'] ?? 0),
            'refundables' => $this->refundables($addons),
        ];
    }

    private function capacity(Facility $facility, array $data, array $summary): array
    {
        $isWhole = $data['booking_type'] === 'whole';
        $price = $facility->prices->firstWhere('price_type', $isWhole ? 'whole' : 'individual');
        $selected = $summary['selectedPriceDetails'];

        return [
            'rows' => [
                'Booking Type' => ucfirst($data['booking_type']),
                'Date From' => $this->date($data['date_from'] ?: $price?->date_from) ?? 'N/A',
                'Date To' => $this->date($data['date_to'] ?: $price?->date_to) ?? 'N/A',
                'Time' => $isWhole ? $this->times($data['time_start'] ?? null, $data['time_end'] ?? null, ' - ') : null,
            ] + ($selected ? [$selected['name'] => self::peso($selected['price'])] : [])
              + collect($summary['quantityDetails'])
                  ->mapWithKeys(fn ($item) => ["{$item['name']} (x{$item['quantity']})" => self::peso($item['total'])])->all(),
            'addons' => $this->addonLines(collect($data['addons_breakdown'] ?? [])->map(fn ($addon) => $addon + [
                'type' => $addon['price_type'],
                'is_quantity_based' => $addon['is_quantity'],
                'nights' => $addon['days_or_nights'],
                'total' => $addon['line_total'],
            ])),
            'refundables' => collect($data['refundable_addons'] ?? [])
                ->map(fn ($addon) => ['name' => $addon['name'], 'total' => $addon['price']])->all(),
        ];
    }

    /** The values of one add-on from the fields of the booking form. */
    private function fields(array $addons, $id): array
    {
        return [
            'type' => $addons['addon_types'][$id] ?? '',
            'billing_cycle' => $addons['addon_billing_cycle'][$id] ?? 'per_contract',
            'base_price' => (float) ($addons['addon_values'][$id] ?? 0),
            'quantity' => (int) ($addons['addon_quantity'][$id] ?? 0),
            'nights' => (int) ($addons['addon_nights'][$id] ?? 1),
            'is_quantity_based' => (bool) ($addons['addon_is_quantity_based'][$id] ?? false),
            'date_from' => $addons['addon_date_from'][$id] ?? null,
            'date_to' => $addons['addon_date_to'][$id] ?? null,
        ];
    }

    private function addonLines($lines): array
    {
        return $lines->filter(fn ($line) => $line && $line['total'] > 0)
            ->map(fn ($line) => [
                'name' => $line['name']
                    . ($line['is_quantity_based'] && $line['quantity'] > 0 ? " (x{$line['quantity']})" : '')
                    . ($line['billing_cycle'] === 'per_day' && $line['nights'] > 1 ? " ({$line['nights']} days)" : ''),
                'dates' => $line['billing_cycle'] === 'per_day' ? $this->dates($line['date_from'], $line['date_to']) : null,
                'total' => (float) $line['total'],
            ])->values()->all();
    }

    private function refundables(array $addons): array
    {
        return collect($addons['refundable_addon_names'] ?? [])
            ->map(fn ($name, $id) => ['name' => $name, 'total' => (float) Arr::get($addons, "refundable_addon_prices.$id", 0)])
            ->filter(fn ($addon) => $addon['total'] > 0)
            ->values()->all();
    }

    private function date($value, string $format = 'F d, Y'): ?string
    {
        return $value ? Carbon::parse($value)->format($format) : null;
    }

    private function dates($from, $to): ?string
    {
        [$from, $to] = [$this->date($from, 'M d, Y'), $this->date($to, 'M d, Y')];

        return match (true) {
            $from && $to => "Date Range: $from - $to",
            (bool) $from => "Start Date: $from",
            (bool) $to => "End Date: $to",
            default => null,
        };
    }

    private function times($start, $end, string $separator): ?string
    {
        if (! $start || ! $end) {
            return null;
        }

        return implode($separator, array_unique([$this->date($start, 'h:i A'), $this->date($end, 'h:i A')]));
    }
}
