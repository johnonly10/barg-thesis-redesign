<?php

namespace App\Http\Requests\Admin;

use Illuminate\Support\Str;

class UpdateAdminPhoneRequest extends AdminRequest
{
    public function rules(): array
    {
        return ['phone_number' => 'nullable|string'];
    }

    public function normalizedPhoneNumber(): string
    {
        return (string) Str::of($this->phone_number)
            ->replaceStart('+63', '')
            ->replaceStart('0', '')
            ->prepend('+63');
    }
}
