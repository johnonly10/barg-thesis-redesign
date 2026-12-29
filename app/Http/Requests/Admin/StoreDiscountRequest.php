<?php

namespace App\Http\Requests\Admin;

class StoreDiscountRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'percent' => 'required|numeric|min:0|max:100',
            'requires_proof' => 'nullable|boolean',
            'active' => 'nullable|boolean',
        ];
    }

    public function discountData(): array
    {
        return array_merge($this->validated(), [
            'requires_proof' => $this->boolean('requires_proof'),
            'active' => $this->boolean('active'),
        ]);
    }
}
