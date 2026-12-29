<?php

namespace App\Http\Requests\Admin;

use App\Exceptions\ActionNotAllowedException;

class UpdateReservationStatusRequest extends AdminRequest
{
    protected function prepareForValidation(): void
    {
        $reservation = $this->route('reservation');

        if (empty($reservation->nextStatuses())) {
            throw new ActionNotAllowedException([
                'error' => 'Status cannot be changed from ' . $reservation->status . '. This status is final.',
            ], 403);
        }
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'in:' . implode(',', $this->route('reservation')->nextStatuses())],
            'cancellation_reason' => 'required_if:status,canceled|string|max:500',
        ];
    }
}
