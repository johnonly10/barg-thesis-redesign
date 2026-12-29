<?php

namespace App\Http\Requests\Admin;

class StoreAddonRequest extends AdminRequest
{
    public function rules(): array
    {
        return $this->sharedRules() + match ($this->price_type) {
            'per_unit' => ['capacity' => 'required|integer|min:1'],
            'per_night' => ['capacity' => 'nullable', 'quantity_night' => 'nullable|integer|min:1'],
            'per_item' => ['capacity' => 'nullable', 'quantity_item' => 'required|integer|min:1'],
            'flat_rate' => ['capacity' => 'nullable'],
            default => [],
        };
    }

    protected function sharedRules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'price_type' => 'required|in:per_unit,flat_rate,per_night,per_item',
            'description' => 'nullable|string',
            'base_price' => 'required|numeric|min:0',
            'billing_cycle' => 'required|in:per_day,per_contract',
            'show' => 'required|in:both',
            'is_available' => 'sometimes|boolean',
            'is_refundable' => 'sometimes|boolean',
            'is_based_on_quantity' => 'sometimes|boolean',
            'quantity' => 'nullable|integer|min:1',
        ];
    }

    /**
     * Validated columns, with the checkboxes read from their presence in the form.
     */
    public function addonData(): array
    {
        return collect($this->validated())->except(['quantity_night', 'quantity_item'])->merge([
            'is_available' => $this->has('is_available'),
            'is_refundable' => $this->has('is_refundable'),
            'is_based_on_quantity' => $this->has('is_based_on_quantity'),
        ])->all();
    }
}
