<?php

namespace App\Services\User\Reservations;

use App\Models\Facility;
use App\Models\FacilityAttribute;
use Carbon\Carbon;

/**
 * Data of the reservation checkout page.
 */
class ReservationSummaryService
{
    public function summarize(Facility $facility, array $data): array
    {
        $dateFrom = $data['date_from'] ?? null;
        $dateTo = $data['date_to'] ?? null;
        $days = $dateFrom && $dateTo ? Carbon::parse($dateFrom)->diffInDays(Carbon::parse($dateTo)) + 1 : 1;
        $isIndividual = $facility->facility_type === 'individual';
        $listsPrices = $isIndividual || ($data['booking_type'] ?? null) === 'shared';

        return [
            'facilityAttribute' => $this->attribute($facility, $data),
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'roomName' => $this->roomName($facility, $data),
            'quantityDetails' => $listsPrices ? $this->quantityDetails($facility, $data, $isIndividual ? 1 : $days) : [],
            'selectedPriceDetails' => $this->selectedPrice($facility, $data, $listsPrices, $days),
            'time_start' => $data['time_start'] ?? null,
            'time_end' => $data['time_end'] ?? null,
            'selectedPriceId' => $data['whole_price_id'] ?? $data['price_id'] ?? null,
            'requiresDiscountProof' => ! empty($data['requires_discount_proof'])
                || ! empty($data['discount_price_id'])
                || ! empty($data['internal_discount_price_ids']),
        ];
    }

    private function attribute(Facility $facility, array $data): ?FacilityAttribute
    {
        return $facility->facility_type === 'whole_place'
            ? $facility->wholePlaceAttribute()
            : $facility->facilityAttributes->find($data['selected_room_id'] ?? $data['facility_attribute_id'] ?? null);
    }

    private function roomName(Facility $facility, array $data): ?string
    {
        return match (true) {
            $facility->facility_type === 'individual' => $data['facility_attributes_name'],
            $facility->facility_type === 'whole_place' => $data['facility_name'] ?? 'Not Applicable',
            $facility->isBookedByRoom() => $data['room_name'] ?? $data['facility_attributes_name']
                ?? ($data['booking_type'] === 'whole' ? 'Whole Place' : 'Room'),
            default => $facility->name,
        };
    }

    private function quantityDetails(Facility $facility, array $data, $days): array
    {
        $details = [];

        foreach ($data['internal_quantity'] ?? [] as $priceId => $quantity) {
            $price = $quantity > 0 ? $facility->prices->find($priceId) : null;

            if ($price) {
                $details[] = [
                    'name' => $data['price_names'][$priceId] ?? $price->name,
                    'quantity' => $quantity,
                    'price' => $price->value,
                    'total' => $price->value * $quantity * $days,
                ];
            }
        }

        return $details;
    }

    private function selectedPrice(Facility $facility, array $data, bool $listsPrices, $days): ?array
    {
        $priceId = match (true) {
            $listsPrices => $data['price_id'] ?? null,
            $facility->isBookedByRoom() => $data['whole_price_id'] ?? null,
            default => null,
        };

        $price = $priceId ? $facility->prices->find($priceId) : null;

        return $price ? [
            'name' => $price->name,
            'price' => $price->value,
            'days' => $days,
            'total' => $price->value * $days,
        ] : null;
    }
}
