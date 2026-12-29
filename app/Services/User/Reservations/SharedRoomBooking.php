<?php

namespace App\Services\User\Reservations;

use App\Models\Availability;
use App\Models\Payment;
use Carbon\Carbon;

class SharedRoomBooking extends Booking
{
    public function book(ReservationDetails $details): Payment
    {
        $room = $details->facility->facilityAttributes()->find($details->get('facility_attribute_id'))
            ?? throw new \Exception('No room is available for you in this facility.');
        $price = $this->defaultPrice($details, 'individual');
        $dateFrom = $details->get('date_from');
        $dateTo = $details->get('date_to');
        $quantity = max(1, (int) array_sum($details->get('internal_quantity', [])));

        $availabilities = $this->availabilityPerDay($dateFrom, $dateTo, function (string $day) use ($details, $room, $quantity) {
            $remaining = $this->remainingOn($details, $room, $day, (int) $room->capacity) - $quantity;

            if ($remaining < 0) {
                throw new \Exception('There are not enough places left on ' . Carbon::parse($day)->format('M j, Y') . '.');
            }

            return Availability::create([
                'facility_id' => $details->facility->id,
                'facility_attribute_id' => $room->id,
                'remaining_capacity' => $remaining,
                'date_from' => $day,
                'date_to' => $day,
            ]);
        });

        $payment = $this->createPayment($details, $availabilities->first(), $quantity);

        if ($details->get('requires_discount_proof')) {
            $this->attachDiscountProof($details, $payment, [
                $details->get('discount_price_id'),
                ...$details->get('internal_discount_price_ids', []),
            ]);
        }

        $transactions = $availabilities->flatMap(fn ($availability) => $this->createSelectedPriceTransactions($details, $payment, $availability, $room, $price));

        $this->requestQualificationApproval($details, $availabilities->first());

        $addons = $details->get('shared_addons', []);
        $this->addons->reserve(
            $transactions,
            AddonSelection::fromForm($addons, $dateFrom, $dateTo),
            AddonSelection::refundablesFromForm($addons),
            $dateFrom,
            $dateTo,
        );

        return $payment;
    }
}
