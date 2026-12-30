<?php

namespace App\Services\Shared;

use App\Models\Availability;
use App\Models\FacilityAttribute;
use App\Models\Payment;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Counts the free places of a room or place from its bookings. Every booked day has its own availability record;
 * all records of one day carry the same number, because the calendars read it from any of them.
 * The facility has to be locked while the result is used to book or cancel.
 */
class AvailabilityService
{
    public static function capacityOf(FacilityAttribute $attribute): int
    {
        return (int) ($attribute->facility->facility_type === 'whole_place'
            ? ($attribute->whole_capacity ?: $attribute->capacity)
            : ($attribute->capacity ?: $attribute->whole_capacity));
    }

    /**
     * @return array<string, int> places left for every day, by date
     */
    public function remainingPerDay(FacilityAttribute $attribute, string $from, string $to): array
    {
        $capacity = self::capacityOf($attribute);
        $isWholePlace = $attribute->facility->facility_type === 'whole_place';
        $taken = array_fill_keys($this->days($from, $to), 0);

        $records = $this->records($attribute, $from, $to)
            ->with(['transactionReservations.payment:id,status', 'transactionReservations.price:id,price_type'])
            ->orderBy('id')
            ->get();

        foreach ($records as $record) {
            $lines = $record->transactionReservations;
            $active = $lines->filter(fn ($line) => $line->payment?->status !== 'canceled');
            $isWhole = $active->contains(fn ($line) => $isWholePlace || $line->price?->price_type === 'whole');
            $places = $isWhole ? $capacity : (int) $active->sum('quantity');

            foreach ($this->days(max($from, $this->date($record->date_from)), min($to, $this->date($record->date_to))) as $day) {
                // Old stays only linked their first day to the booking: the number saved for the other days still counts.
                $taken[$day] = $lines->isEmpty()
                    ? max($taken[$day], $capacity - $record->remaining_capacity)
                    : $taken[$day] + $places;
            }
        }

        return array_map(fn (int $places) => max(0, $capacity - $places), $taken);
    }

    /**
     * Save the places that are left on the days of a reservation, after it was placed or canceled.
     */
    public function refreshReservation(Payment $reservation): void
    {
        $reservation->transactionReservations()->with('availability.facilityAttribute.facility')->get()
            ->pluck('availability')
            ->filter(fn (?Availability $record) => $record?->facilityAttribute && $record->date_from && $record->date_to)
            ->groupBy('facility_attribute_id')
            ->each(fn (Collection $records) => $this->refresh(
                $records->first()->facilityAttribute,
                $this->date($records->min('date_from')),
                $this->date($records->max('date_to')),
            ));
    }

    /**
     * @return Collection<int, Availability> the records whose number was wrong
     */
    public function refresh(FacilityAttribute $attribute, string $from, string $to, bool $save = true): Collection
    {
        $remaining = $this->remainingPerDay($attribute, $from, $to);

        $changed = $this->records($attribute, $from, $to)->has('transactionReservations')->get()
            ->each(fn (Availability $record) => $record->remaining_capacity = min(array_intersect_key(
                $remaining,
                array_flip($this->days(max($from, $this->date($record->date_from)), min($to, $this->date($record->date_to))))
            )))
            ->filter->isDirty('remaining_capacity');

        if ($save) {
            $changed->groupBy('remaining_capacity')
                ->each(fn (Collection $records, $left) => Availability::whereKey($records->modelKeys())->update(['remaining_capacity' => $left]));
        }

        return $changed;
    }

    private function records(FacilityAttribute $attribute, string $from, string $to): Builder
    {
        return Availability::where('facility_attribute_id', $attribute->id)
            ->whereDate('date_from', '<=', $to)
            ->whereDate('date_to', '>=', $from);
    }

    /** @return string[] */
    private function days(string $from, string $to): array
    {
        return collect(CarbonPeriod::create($from, $to))->map->toDateString()->all();
    }

    private function date($date): string
    {
        return Carbon::parse($date)->toDateString();
    }
}
