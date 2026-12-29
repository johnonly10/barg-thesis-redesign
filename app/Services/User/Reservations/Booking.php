<?php

namespace App\Services\User\Reservations;

use App\Models\Availability;
use App\Models\FacilityAttribute;
use App\Models\Payment;
use App\Models\PaymentDetail;
use App\Models\PaymentPriceDiscount;
use App\Models\Price;
use App\Models\QualificationApproval;
use App\Models\TransactionReservation;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

/**
 * Steps shared by the bookings of every facility type.
 */
abstract class Booking
{
    public function __construct(protected AddonReservationService $addons) {}

    abstract public function book(ReservationDetails $details): Payment;

    /**
     * One availability record per day of the stay.
     *
     * @param  callable(string): Availability  $create
     * @return Collection<int, Availability>
     */
    protected function availabilityPerDay($dateFrom, $dateTo, callable $create): Collection
    {
        if (! $dateFrom || ! $dateTo) {
            throw new \Exception('Please choose the dates of your reservation.');
        }

        return collect(CarbonPeriod::create($dateFrom, $dateTo))
            ->map(fn ($day) => $create($day->toDateString()))
            ->values();
    }

    /**
     * Block the whole place or room for every day of the stay.
     *
     * @throws \Exception when a part of it is already taken on one of the days
     */
    protected function blockPerDay(ReservationDetails $details, FacilityAttribute $attribute, $dateFrom, $dateTo): Collection
    {
        $capacity = (int) ($attribute->capacity ?: $attribute->whole_capacity);

        return $this->availabilityPerDay($dateFrom, $dateTo, function (string $day) use ($details, $attribute, $capacity) {
            if ($this->remainingOn($details, $attribute, $day, $capacity) < $capacity) {
                throw new \Exception('This place is already reserved on ' . Carbon::parse($day)->format('M j, Y') . '. Please choose another date.');
            }

            return Availability::create([
                'facility_id' => $details->facility->id,
                'facility_attribute_id' => $attribute->id,
                'remaining_capacity' => 0,
                'date_from' => $day,
                'date_to' => $day,
                'time_start' => $details->get('time_start'),
                'time_end' => $details->get('time_end'),
            ]);
        });
    }

    /** Places left on a day: the latest record of that day counts, and without one nothing is taken yet. */
    protected function remainingOn(ReservationDetails $details, FacilityAttribute $attribute, string $day, int $capacity): int
    {
        return Availability::where('facility_id', $details->facility->id)
            ->where('facility_attribute_id', $attribute->id)
            ->whereDate('date_from', '<=', $day)
            ->whereDate('date_to', '>=', $day)
            ->latest('id')
            ->value('remaining_capacity') ?? $capacity;
    }

    protected function createPayment(ReservationDetails $details, Availability $availability, int $quantity): Payment
    {
        $payment = Payment::create([
            'availability_id' => $availability->id,
            'user_id' => $details->user->id,
            'status' => 'pending',
            'total_price' => $details->get('subtotal', 0),
        ]);

        PaymentDetail::create([
            'payment_id' => $payment->id,
            'facility_id' => $details->facility->id,
            'quantity' => $quantity,
            'total_price' => $payment->total_price,
        ]);

        return $payment;
    }

    /**
     * Attach the uploaded proof to every discounted price of the booking.
     */
    protected function attachDiscountProof(ReservationDetails $details, Payment $payment, array $priceIds): void
    {
        if (! $details->discountProofPath) {
            return;
        }

        foreach (array_filter($priceIds) as $priceId) {
            PaymentPriceDiscount::create([
                'payment_id' => $payment->id,
                'price_id' => $priceId,
                'discount_proof_path' => $details->discountProofPath,
            ]);
        }
    }

    protected function createTransaction(
        ReservationDetails $details,
        Payment $payment,
        Availability $availability,
        $attributeId,
        $priceId,
        int $quantity = 1,
    ): TransactionReservation {
        return TransactionReservation::create([
            'availability_id' => $availability->id,
            'facility_attribute_id' => $attributeId,
            'price_id' => $priceId,
            'payment_id' => $payment->id,
            'quantity' => $quantity,
            'user_id' => $details->user->id,
            'status' => 'pending',
        ])->setRelation('availability', $availability);
    }

    /**
     * One transaction for every price selected on the day, or the default price when nothing was selected.
     *
     * @return TransactionReservation[]
     */
    protected function createSelectedPriceTransactions(
        ReservationDetails $details,
        Payment $payment,
        Availability $availability,
        FacilityAttribute $attribute,
        Price $defaultPrice,
    ): array {
        $lines = [];

        foreach ($details->get('internal_quantity', []) as $priceId => $quantity) {
            if ((int) $quantity > 0 && $details->facility->prices->find($priceId)) {
                $lines[] = [$priceId, (int) $quantity];
            }
        }

        if ($details->get('selected_price') && $details->facility->prices->find($details->get('price_id'))) {
            $lines[] = [$details->get('price_id'), 1];
        }

        return array_map(
            fn ($line) => $this->createTransaction($details, $payment, $availability, $attribute->id, $line[0], $line[1]),
            $lines ?: [[$defaultPrice->id, 1]]
        );
    }

    protected function requestQualificationApproval(ReservationDetails $details, Availability $availability): void
    {
        QualificationApproval::create([
            'availability_id' => $availability->id,
            'user_id' => $details->user->id,
            'qualification' => $details->qualificationPath,
            'status' => 'pending',
        ]);
    }

    protected function defaultPrice(ReservationDetails $details, string $type): Price
    {
        return $details->facility->prices()->where('price_type', $type)->firstOrFail();
    }
}
