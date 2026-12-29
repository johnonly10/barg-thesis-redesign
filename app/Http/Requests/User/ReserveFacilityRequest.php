<?php

namespace App\Http\Requests\User;

use App\Models\Price;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class ReserveFacilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'facility_id' => 'required|exists:facilities,id',
            'total_price' => 'required|numeric|min:0',
            'facility_type' => 'required|in:individual,whole_place,both',
            'selected_price' => 'nullable|numeric|min:0',
            'date_from' => ['nullable', 'date', $this->notPast(...)],
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'whole_date_from' => ['nullable', 'date', $this->notPast(...)],
            'whole_date_to' => 'nullable|date|after_or_equal:whole_date_from',
        ];
    }

    /**
     * A stay cannot start in the past. Only a rate with a fixed period, such as a semester
     * in a dormitory, can still be booked after its first day, until the period is over.
     */
    private function notPast(string $attribute, mixed $value, Closure $fail): void
    {
        if (Carbon::parse($value)->startOfDay()->gte(today())) {
            return;
        }

        $isRunningPeriod = Price::where('facility_id', $this->input('facility_id'))
            ->where('is_based_on_days', true)
            ->whereDate('date_from', Carbon::parse($value))
            ->whereDate('date_to', '>=', today())
            ->exists();

        if (! $isRunningPeriod) {
            $fail('The first day cannot be in the past.');
        }
    }
}
