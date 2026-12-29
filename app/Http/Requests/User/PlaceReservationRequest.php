<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class PlaceReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'qualification' => 'nullable|file|max:1024|mimes:pdf,doc,docx,jpg,jpeg,png',
            'discount_proof' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png',
        ] + match (session('reservation_data.facility_type')) {
            'individual' => [
                'facility_attribute_id' => 'required|exists:facility_attributes,id',
                'date_from' => 'nullable|date',
                'date_to' => 'nullable|date|after_or_equal:date_from',
            ],
            'whole_place' => [
                'date_from' => 'required|date',
                'date_to' => 'required|date|after_or_equal:date_from',
                'time_start' => 'nullable|date_format:H:i',
                'time_end' => 'nullable|date_format:H:i',
            ],
            default => [],
        };
    }

    /**
     * The reservation as it was priced. Dates and room of the form are not used, because the price belongs to the quoted ones.
     */
    public function reservationData(): array
    {
        return session('reservation_data', []);
    }
}
