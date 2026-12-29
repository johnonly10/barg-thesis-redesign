<?php

namespace App\Http\Requests\Admin;

use App\Models\Facility;
use Illuminate\Validation\Rule;

class UpdateFacilityRequest extends StoreFacilityRequest
{
    private ?Facility $facility = null;

    public function facility(): Facility
    {
        return $this->facility ??= Facility::findOrFail($this->route('id'));
    }

    /**
     * When neither rooms nor a capacity are submitted, the facility keeps the ones it has.
     */
    protected function prepareForValidation(): void
    {
        $attributes = $this->facility()->facilityAttributes;

        if ($this->facility_type !== 'both' || $this->filled('facility_attributes_json') || $this->filled('whole_capacity')) {
            return;
        }

        if ($attributes->whereNotNull('capacity')->isNotEmpty()) {
            $this->merge(['facility_attributes_json' => $attributes->toJson()]);
        } elseif ($whole = $attributes->firstWhere('whole_capacity', '!=', null)) {
            $this->merge(['whole_capacity' => $whole->whole_capacity]);
        }
    }

    public function rules(): array
    {
        return $this->typeRules() + [
            'name' => ['required', Rule::unique('facilities', 'name')->ignore($this->facility()->id)],
            'rules_and_regulations' => 'nullable|string|max:2000',
        ] + $this->sharedRules();
    }

    public function facilityAttributes(): array
    {
        $usesWholeCapacity = $this->facility_type === 'whole_place'
            || ($this->facility_type === 'both' && empty($this->submittedRooms()));

        if (! $usesWholeCapacity) {
            return $this->submittedRooms();
        }

        return $this->whole_capacity ? [[
            'id' => $this->facility()->facilityAttributes->firstWhere('whole_capacity', '!=', null)?->id,
            'whole_capacity' => $this->whole_capacity,
        ]] : [];
    }

    protected function submittedRooms(): array
    {
        return array_values(array_filter(parent::submittedRooms(), fn (array $room) => ! empty($room['room_name'])
            || ! empty($room['capacity'])
            || ! empty($room['sex_restriction'])
            || ! empty($room['whole_capacity'])));
    }
}
