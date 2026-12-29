<?php

namespace App\Services\User\Reservations;

use App\Models\Facility;
use App\Models\User;

/**
 * Everything a booking needs to be saved.
 */
final readonly class ReservationDetails
{
    /**
     * @param  array  $data  the "reservation_data" of the session
     */
    public function __construct(
        public User $user,
        public Facility $facility,
        public array $data,
        public ?string $qualificationPath,
        public ?string $discountProofPath,
    ) {}

    public function get(string $key, $default = null)
    {
        return $this->data[$key] ?? $default;
    }
}
