<?php

namespace App\Services\Shared;

use App\Models\Availability;
use App\Models\Facility;
use App\Models\FacilityAttribute;
use App\Models\Payment;
use App\Models\Price;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Finds and compares facilities for customers.
 */
class FacilityCatalogService
{
    public const SORTS = [
        'newest' => 'Newest',
        'popular' => 'Most Booked',
        'rating' => 'Top Rated',
        'price' => 'Lowest Rate',
        'capacity' => 'Largest Capacity',
    ];

    private const RELATIONS = ['prices', 'facilityAttributes', 'addons'];

    /**
     * @param  array{search?: ?string, type?: ?string, guests?: ?int, date?: ?string, sort?: ?string}  $filters
     */
    public function find(array $filters = []): Collection
    {
        $facilities = $this->query()
            ->when($filters['search'] ?? null, fn (Builder $query, $search) => $query->whereAny(['name', 'description'], 'LIKE', "%{$search}%"))
            ->when($filters['type'] ?? null, fn (Builder $query, $type) => $query->whereIn('facility_type', [$type, 'both']))
            ->latest()
            ->get()
            ->when($filters['guests'] ?? null, fn (Collection $all, $guests) => $all
                ->filter(fn (Facility $facility) => $this->capacity($facility) >= $guests))
            ->when($filters['date'] ?? null, fn (Collection $all, $date) => $all
                ->filter(fn (Facility $facility) => $this->hasSpaceOn($facility, $date)));

        $sorted = match ($filters['sort'] ?? null) {
            'popular' => $facilities->sortByDesc('bookings_count'),
            'rating' => $facilities->sortByDesc('rating'),
            'price' => $facilities->sortBy(fn (Facility $facility) => $this->startingPrice($facility)?->value ?? PHP_INT_MAX),
            'capacity' => $facilities->sortByDesc(fn (Facility $facility) => $this->capacity($facility)),
            default => $facilities,
        };

        return $sorted->values();
    }

    /** @param  int[]  $ids */
    public function findMany(array $ids): Collection
    {
        return $this->query()->findMany($ids)->sortBy(fn (Facility $facility) => array_search($facility->id, $ids))->values();
    }

    /** Facilities with a similar size, then a similar rate. */
    public function similar(Facility $facility, int $limit = 3): Collection
    {
        $distance = fn ($a, $b) => abs(log(max(1, $a)) - log(max(1, $b)));

        return $this->query()->whereKeyNot($facility->id)->get()
            ->sortBy(fn (Facility $other) => $distance($this->capacity($other), $this->capacity($facility))
                + $distance($this->startingPrice($other)?->value, $this->startingPrice($facility)?->value) / 2)
            ->take($limit)->values();
    }

    public function capacity(Facility $facility): int
    {
        return (int) max(
            $facility->facilityAttributes->max('whole_capacity'),
            $facility->facilityAttributes->sum('capacity'),
        );
    }

    /** The lowest rate that needs no proof of a discount. */
    public function startingPrice(Facility $facility): ?Price
    {
        return ($facility->prices->where('is_this_a_discount', false)->whenEmpty(fn () => $facility->prices))->sortBy('value')->first();
    }

    /** Services that can be added to a booking. */
    public function services(Facility $facility): Collection
    {
        return $facility->addons->filter(fn ($addon) => $addon->show === 'both' && $addon->is_available && ! $addon->is_refundable)->values();
    }

    /** Amounts that are given back after the event. */
    public function deposits(Facility $facility): Collection
    {
        return $facility->addons->filter(fn ($addon) => $addon->show === 'both' && $addon->is_available && $addon->is_refundable)->values();
    }

    /** Whether the place, or at least one of its rooms, still takes bookings on a day. */
    public function hasSpaceOn(Facility $facility, string $date): bool
    {
        $attributes = $facility->facilityAttributes
            ->filter(fn (FacilityAttribute $attribute) => $attribute->capacity > 0 || $attribute->whole_capacity > 0);

        if ($attributes->isEmpty()) {
            return false;
        }

        // The latest record of a day holds what is left of it.
        $remaining = Availability::where('facility_id', $facility->id)
            ->whereDate('date_from', '<=', $date)->whereDate('date_to', '>=', $date)
            ->orderBy('id')->pluck('remaining_capacity', 'facility_attribute_id');

        return $attributes->contains(fn (FacilityAttribute $attribute) => ($remaining[$attribute->id] ?? 1) > 0);
    }

    private function query(): Builder
    {
        return Facility::with(self::RELATIONS)->withRating()->where('archived', 0)
            ->addSelect(['bookings_count' => Payment::selectRaw('COUNT(*)')
                ->join('availabilities', 'availabilities.id', '=', 'payments.availability_id')
                ->whereColumn('availabilities.facility_id', 'facilities.id')
                ->where('payments.status', '!=', 'canceled')]);
    }
}
