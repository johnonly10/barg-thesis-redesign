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
use App\Services\Shared\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Steps shared by the bookings of every facility type.
 */
abstract class Booking
{
    public function __construct(protected AddonReservationService $addons, protected AvailabilityService $availabilities) {}

    abstract public function book(ReservationDetails $details): Payment;

    /**
     * Take places for every day of the stay: one availability record per day.
     *
     * @return Collection<int, Availability>
     *
     * @throws \Exception when there are not enough places left on one of the days
     */
    protected function takePerDay(ReservationDetails $details, FacilityAttribute $attribute, $dateFrom, $dateTo, int $places): Collection
    {
        return $this->reserveDays($details, $attribute, $dateFrom, $dateTo, function (string $day, int $remaining) use ($places) {
            if ($remaining < $places) {
                throw new \Exception('There are not enough places left on ' . Carbon::parse($day)->format('M j, Y') . '.');
            }

            return ['remaining_capacity' => $remaining - $places];
        });
    }

    /**
     * Block the whole place or room for every day of the stay.
     *
     * @throws \Exception when a part of it is already taken on one of the days
     */
    protected function blockPerDay(ReservationDetails $details, FacilityAttribute $attribute, $dateFrom, $dateTo): Collection
    {
        return $this->reserveDays($details, $attribute, $dateFrom, $dateTo, function (string $day, int $remaining) use ($details, $attribute) {
            if ($remaining < AvailabilityService::capacityOf($attribute)) {
                throw new \Exception('This place is already reserved on ' . Carbon::parse($day)->format('M j, Y') . '. Please choose another date.');
            }

            return ['remaining_capacity' => 0, 'time_start' => $details->get('time_start'), 'time_end' => $details->get('time_end')];
        });
    }

    /** @param  callable(string, int): array  $values  checks the places left on a day and returns the values to save */
    private function reserveDays(ReservationDetails $details, FacilityAttribute $attribute, $dateFrom, $dateTo, callable $values): Collection
    {
        if (! $dateFrom || ! $dateTo) {
            throw new \Exception('Please choose the dates of your reservation.');
        }

        $remaining = $this->availabilities->remainingPerDay($attribute, Carbon::parse($dateFrom)->toDateString(), Carbon::parse($dateTo)->toDateString());

        return collect($remaining)->map(fn (int $places, string $day) => Availability::create([
            'facility_id' => $details->facility->id,
            'facility_attribute_id' => $attribute->id,
            'date_from' => $day,
            'date_to' => $day,
        ] + $values($day, $places)))->values();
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
     * The prices selected in the form with their quantities, or the default price when nothing was selected.
     * Every quantity takes that many places.
     *
     * @return array<int, array{int|string, int}>
     */
    protected function selectedPrices(ReservationDetails $details, Price $defaultPrice): array
    {
        $lines = [];

        foreach ($details->get('internal_quantity', []) as $priceId => $quantity) {
            if ((int) $quantity > 0 && $details->facility->prices->find($priceId)) {
                $lines[] = [$priceId, (int) $quantity];
            }
        }

        if ($details->get('selected_price') && $details->facility->prices->find($details->get('price_id'))) {
            $lines[] = [$details->get('price_id'), 1];
        }

        return $lines ?: [[$defaultPrice->id, 1]];
    }

    /**
     * One transaction for every selected price.
     *
     * @param  array<int, array{int|string, int}>  $prices
     * @return TransactionReservation[]
     */
    protected function createSelectedPriceTransactions(
        ReservationDetails $details,
        Payment $payment,
        Availability $availability,
        FacilityAttribute $attribute,
        array $prices,
    ): array {
        return array_map(
            fn ($line) => $this->createTransaction($details, $payment, $availability, $attribute->id, $line[0], $line[1]),
            $prices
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
