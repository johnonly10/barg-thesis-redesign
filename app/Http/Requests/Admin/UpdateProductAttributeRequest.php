<?php

namespace App\Http\Requests\Admin;

class UpdateProductAttributeRequest extends AdminRequest
{
    public function rules(): array
    {
        return ['name' => 'required'];
    }
}
