<?php

namespace App\Http\Requests\Admin;

class UpdatePositionRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50'],
        ];
    }
}
