<?php

namespace App\Services\Admin;

use App\Models\Availability;
use App\Models\Facility;
use App\Models\Payment;
use App\Models\TransactionReservation;
use App\Services\Shared\ReservationPeriodService;
use App\Support\Reports\DateRange;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Which days of a facility are taken, for the calendar, the facility pages and the reports.
 */
class FacilityUsageService
{
    /** Statuses that mean the facility is really used on a day. */
    private const IN_USE = ['reserved', 'completed'];

    public function __construct(private ReservationPeriodService $periods) {}

    public function query(): Builder
    {
        return Payment::with(['user', 'updatedBy', 'availability.facility', 'availability.facilityAttribute', 'transactionReservations.availability']);
    }

    /**
     * Reservations with at least one day in the range, the first stay first.
     */
    public function reservations(?DateRange $range, ?int $facilityId = null, ?string $status = null): Collection
    {
        return $this->query()
            ->when($facilityId, fn (Builder $query) => $query->whereRelation('availability', 'facility_id', $facilityId))
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($range, fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->whereHas('transactionReservations.availability', $this->overlaps($range))
                ->orWhere(fn (Builder $single) => $single->whereDoesntHave('transactionReservations')->whereHas('availability', $this->overlaps($range)))))
            ->get()
            ->each($this->attachStay(...))
            ->sortBy('date_from')
            ->values();
    }

    /** First day, last day and a readable text of the whole stay. */
    public function attachStay(Payment $payment): void
    {
        $this->periods->attachTo($payment);

        $payment->date_from = $payment->grouped_availabilities->min('date_from');
        $payment->date_to = $payment->grouped_availabilities->max('date_to');
        $payment->stay = $payment->reservation_range ?: null;
    }

    /**
     * Days in use per facility, the busiest first.
     */
    public function utilization(DateRange $range, ?int $facilityId = null): Collection
    {
        $booked = $this->bookedDays($range, $facilityId, self::IN_USE)->groupBy('facility_id');

        return $this->facilities($facilityId)->map(function (Facility $facility) use ($booked, $range) {
            $days = $booked->get($facility->id, collect());

            return [
                'id' => $facility->id,
                'facility' => $facility->name,
                'type' => $this->typeLabel($facility),
                'reservations' => $days->unique('payment_id')->count(),
                'days' => $days->unique('date')->count(),
                'rate' => $days->unique('date')->count() / $range->days() * 100,
            ];
        })->toBase()->sortByDesc('days')->values();
    }

    /**
     * Free, partly booked and full days per facility.
     */
    public function availability(DateRange $range, ?int $facilityId = null): Collection
    {
        $states = $this->dayStates($range, $facilityId);

        return $this->facilities($facilityId)->map(function (Facility $facility) use ($states, $range) {
            $days = collect($states[$facility->id] ?? []);
            $full = $days->filter(fn ($state) => $state === 'full')->count();

            return [
                'facility' => $facility->name,
                'status' => $facility->status,
                'capacity' => $facility->totalCapacity(),
                'free' => $range->days() - $days->count(),
                'partly' => $days->count() - $full,
                'full' => $full,
            ];
        })->toBase();
    }

    /**
     * State of every day that has a booking: [facility id => [date => partly|full]].
     */
    public function dayStates(DateRange $range, ?int $facilityId = null): array
    {
        $facilities = $this->facilities($facilityId)->keyBy('id');
        $states = [];

        foreach ($this->bookedDays($range, $facilityId, ['pending', ...self::IN_USE])->groupBy(['facility_id', 'date']) as $id => $dates) {
            if (! $facility = $facilities->get($id)) {
                continue;
            }

            foreach ($dates as $date => $bookings) {
                $places = $bookings->where('whole', false)->sum('quantity')
                    + $bookings->where('whole', true)->unique('attribute_id')->sum('capacity');
                $isFull = $places >= $facility->totalCapacity() || $facility->facility_type === 'whole_place';
                $states[$id][$date] = $isFull ? 'full' : 'partly';
            }
        }

        return $states;
    }

    /**
     * Bookings of the same place that do not fit together on a day.
     *
     * @return Collection<int, array{facility_id: int, facility: string, room: ?string, date: string, payments: array, reason: string}>
     */
    public function conflicts(DateRange $range, ?int $facilityId = null): Collection
    {
        return $this->bookedDays($range, $facilityId, ['pending', ...self::IN_USE])
            ->groupBy(fn (array $day) => "{$day['facility_id']}|{$day['attribute_id']}|{$day['date']}")
            ->map(function (Collection $days) {
                $payments = $days->unique('payment_id');
                $capacity = $days->max('capacity');
                $reason = match (true) {
                    $payments->count() < 2 => null,
                    $days->contains('whole', true) => 'The whole place is booked more than once.',
                    $capacity > 0 && $days->sum('quantity') > $capacity => "{$days->sum('quantity')} places are booked, but there are only $capacity.",
                    default => null,
                };

                return $reason ? [
                    'facility_id' => $days[0]['facility_id'],
                    'facility' => $days[0]['facility'],
                    'room' => $days[0]['room'],
                    'date' => $days[0]['date'],
                    'payments' => $payments->pluck('payment_id')->all(),
                    'reason' => $reason,
                ] : null;
            })
            ->filter()->sortBy('date')->values();
    }

    public function typeLabel(Facility $facility): string
    {
        return ['whole_place' => 'Whole place', 'individual' => 'Per person', 'both' => 'Per person or whole'][$facility->facility_type] ?? $facility->facility_type;
    }

    /**
     * One row for every booked day of every reservation.
     */
    private function bookedDays(DateRange $range, ?int $facilityId, array $statuses): Collection
    {
        [$from, $to] = $range->dates();

        return TransactionReservation::with(['payment', 'availability.facility', 'availability.facilityAttribute', 'price'])
            ->whereHas('payment', fn (Builder $payment) => $payment->whereIn('status', $statuses))
            ->whereHas('availability', fn ($availability) => $this->overlaps($range)($availability)
                ->when($facilityId, fn ($query) => $query->where('facility_id', $facilityId)))
            ->get()
            ->toBase()
            ->flatMap(function (TransactionReservation $line) use ($from, $to) {
                $availability = $line->availability;
                $attribute = $availability->facilityAttribute;
                $days = [];

                foreach (CarbonPeriod::create($availability->date_from, $availability->date_to ?? $availability->date_from) as $day) {
                    $date = $day->toDateString();

                    if ($date < $from || $date > $to) {
                        continue;
                    }

                    $days[] = [
                        'facility_id' => $availability->facility_id,
                        'facility' => $availability->facility->name ?? 'Deleted facility',
                        'attribute_id' => $availability->facility_attribute_id,
                        'room' => $attribute?->room_name,
                        'capacity' => (int) max($attribute?->capacity, $attribute?->whole_capacity),
                        'date' => $date,
                        'payment_id' => $line->payment_id,
                        'quantity' => max(1, (int) $line->quantity),
                        'whole' => $this->isWholeBooking($availability, $line),
                    ];
                }

                return $days;
            });
    }

    private function isWholeBooking(Availability $availability, TransactionReservation $line): bool
    {
        return $availability->facility?->facility_type === 'whole_place' || $line->price?->price_type === 'whole';
    }

    private function overlaps(DateRange $range): callable
    {
        [$from, $to] = $range->dates();

        return fn ($availability) => $availability->where('date_from', '<=', $to)->where('date_to', '>=', $from);
    }

    private function facilities(?int $facilityId): Collection
    {
        return Facility::with('facilityAttributes')
            ->when($facilityId, fn (Builder $query) => $query->whereKey($facilityId), fn (Builder $query) => $query->where('archived', 0))
            ->orderBy('name')->get();
    }
}
