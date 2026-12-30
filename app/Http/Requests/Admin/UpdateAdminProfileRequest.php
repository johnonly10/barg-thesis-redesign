<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UpdateAdminProfileRequest extends AdminRequest
{
    public function rules(): array
    {
        $rules = ['position_id' => ['required', 'exists:positions,id']];

        if ($this->filled('password') || $this->filled('current_password') || $this->filled('password_confirmation')) {
            $rules['current_password'] = ['required', 'string'];
            $rules['password'] = ['required', 'string', Password::defaults(), 'confirmed'];
        }

        return $rules;
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isEmpty() && $this->filled('password')
                    && ! Hash::check($this->current_password, $this->user()->password)) {
                    $validator->errors()->add('current_password', 'Current password is incorrect.');
                }
            },
        ];
    }
}
