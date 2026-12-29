<?php

namespace App\Http\Requests\User;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class UpdateProfileImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['profile_image' => 'required|image|mimes:png,jpg,jpeg|max:2048'];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new ValidationException($validator, redirect()->back()
            ->withErrors($validator)
            ->withInput($this->except('profile_image'))
            ->with('error', 'Validation failed. Please check your input.'));
    }
}
