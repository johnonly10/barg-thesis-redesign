<?php

namespace App\Http\Requests\Admin;

class UpdateSignatureRequest extends StoreSignatureRequest
{
    public function rules(): array
    {
        return parent::rules() + ['order_by' => 'required|integer|min:0'];
    }
}
