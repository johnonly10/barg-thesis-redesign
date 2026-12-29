<?php

namespace App\Http\Requests\Admin;

class StoreProductAttributeRequest extends AdminRequest
{
    public function rules(): array
    {
        return ['name' => 'required|string|max:255|unique:product_attributes,name'];
    }
}
