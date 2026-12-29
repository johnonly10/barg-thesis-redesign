<?php

namespace App\Http\Requests\Admin;

class StoreFacilityRequest extends AdminRequest
{
    private const IMAGE = 'image|mimes:jpeg,png,jpg,gif,svg|max:10240';

    public function rules(): array
    {
        return $this->typeRules() + [
            'name' => 'required|unique:facilities,name',
            'slug' => 'nullable|unique:facilities,slug',
            'rules_and_regulations' => 'required|string|max:2000',
        ] + $this->sharedRules();
    }

    public function messages(): array
    {
        $type = match ($this->facility_type) {
            'both' => 'Both',
            default => 'Individual',
        };

        return [
            'image.image' => 'The main image must be an image file.',
            'image.mimes' => 'The main image must be a file of type: jpeg, png, jpg, gif, svg.',
            'images.min' => 'You must upload at least 5 gallery images.',
            'images.max' => 'You cannot upload more than 7 gallery images.',
            'images.*.image' => 'All gallery images must be image files.',
            'images.*.mimes' => 'All gallery images must be files of type: jpeg, png, jpg, gif, svg.',
            'images.*.max' => 'Each gallery image may not be greater than 10MB.',
            'requirements.file' => 'The requirements must be a file.',
            'requirements.mimes' => 'The requirements file must be a file of type: pdf, doc, docx.',
            'requirements.max' => 'The requirements file may not be greater than 2MB.',
            'facility_attributes_json.required' => "Facility Attributes are required for $type Type. Each room must have a name, capacity, and sex restriction.",
            'facility_attributes.*.room_name.required' => "Room Name is required for $type Type.",
            'facility_attributes.*.capacity.required' => "Capacity is required for $type Type.",
            'facility_attributes.*.sex_restriction.required' => "Sex Restriction is required for $type Type.",
            'facility_attributes_json.required_without' => 'Either individual rooms or whole capacity must be provided for Both Type.',
            'whole_capacity.required_without' => 'Either individual rooms or whole capacity must be provided for Both Type.',
            'whole_capacity.required' => $this->facility_type === 'whole_place'
                ? 'Whole Capacity is required for Whole Place Type. Please provide a valid capacity.'
                : 'Whole Capacity is required when no individual room attributes are specified.',
        ];
    }

    /**
     * Rooms, or a single entry with the whole capacity, that the facility must end up with.
     */
    public function facilityAttributes(): array
    {
        $rooms = $this->submittedRooms();

        if ($this->facility_type === 'individual' || ($this->facility_type === 'both' && isset($rooms[0]['capacity']))) {
            return $rooms;
        }

        return $this->whole_capacity ? [['whole_capacity' => $this->whole_capacity]] : [];
    }

    public function prices(): array
    {
        return array_map(function (array $price) {
            $isBasedOnDays = $price['isBasedOnDays'] == 1;

            return [
                'id' => $price['id'] ?? null,
                'name' => $price['priceName'] ?? $price['name'],
                'value' => $price['priceValue'] ?? $price['value'],
                'price_type' => $price['priceType'] ?? 'individual',
                'is_based_on_days' => $isBasedOnDays,
                'is_there_a_quantity' => $price['isThereAQuantity'] == 1,
                'is_this_a_discount' => $price['isThisADiscount'] == 1,
                'date_from' => $isBasedOnDays ? $price['dateFrom'] : null,
                'date_to' => $isBasedOnDays ? $price['dateTo'] : null,
            ];
        }, json_decode($this->prices_json ?? '', true) ?? []);
    }

    /**
     * Ids that the form submits as a comma separated list.
     */
    public function selectedIds(string $field): array
    {
        return array_values(array_unique(array_map('intval', array_filter(explode(',', $this->input($field) ?? '')))));
    }

    protected function submittedRooms(): array
    {
        return json_decode($this->facility_attributes_json ?? '', true) ?? [];
    }

    protected function sharedRules(): array
    {
        return [
            'facility_type' => 'required|string|in:individual,whole_place,both',
            'description' => 'required|string|max:2000',
            'location' => 'nullable|string|max:255',
            'amenities' => 'nullable|string|max:1000',
            'operating_hours' => 'nullable|string|max:255',
            'image' => 'nullable|' . self::IMAGE,
            'images' => 'nullable|array|min:1|max:7',
            'images.*' => self::IMAGE,
            'whole_capacity' => 'nullable',
            'requirements' => 'nullable|file|mimes:pdf,doc,docx|max:2048',
            'facility_attributes_json' => 'nullable|string',
        ];
    }

    protected function typeRules(): array
    {
        return match ($this->facility_type) {
            'individual' => $this->roomRules(),
            'whole_place' => ['whole_capacity' => 'required|numeric|min:1'],
            'both' => ['facility_selection_both' => 'required|in:whole,room'] + match (true) {
                isset($this->submittedRooms()[0]['capacity']) => $this->roomRules(),
                (bool) $this->input('whole_capacity') => ['whole_capacity' => 'required|numeric|min:1'],
                default => [
                    'facility_attributes_json' => 'required_without:whole_capacity',
                    'whole_capacity' => 'required_without:facility_attributes_json',
                ],
            },
            default => [],
        };
    }

    protected function roomRules(): array
    {
        return [
            'facility_attributes_json' => 'required|string',
            'facility_attributes.*.room_name' => 'required|string|max:255',
            'facility_attributes.*.capacity' => 'required|numeric|min:1|max:50',
            'facility_attributes.*.sex_restriction' => 'required|string|in:male,female,all',
        ];
    }
}
