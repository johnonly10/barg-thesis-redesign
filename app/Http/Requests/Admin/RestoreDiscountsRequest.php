<?php

namespace App\Http\Requests\Admin;

class RestoreDiscountsRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'ids' => 'required|array',
            'ids.*' => 'exists:discounts,id',
        ];
    }
}
