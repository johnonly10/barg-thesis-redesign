<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rules\Password;

class SetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Unverified accounts are sent to the verification page before their input is checked.
     */
    protected function prepareForValidation(): void
    {
        if (is_null($this->user()->email_verified_at)) {
            throw new HttpResponseException(redirect()->route('verification.notice')
                ->with('error', 'Please verify your email first.'));
        }
    }

    public function rules(): array
    {
        return ['password' => ['required', 'string', Password::defaults(), 'confirmed']];
    }
}
