<?php

namespace App\Http\Requests\Admin;

use Illuminate\Auth\Access\Response;

class UpdateAdminProfileImageRequest extends AdminRequest
{
    public function authorize(): bool|Response
    {
        return $this->user()->isAdmin() ? true : Response::deny('Unauthorized.');
    }

    public function rules(): array
    {
        return ['profile_image' => ['required', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048']];
    }

    public function messages(): array
    {
        return [
            'profile_image.required' => 'Please select an image to upload.',
            'profile_image.image' => 'The file must be an image.',
            'profile_image.mimes' => 'The image must be a file of type: jpeg, png, jpg, gif.',
            'profile_image.max' => 'The image may not be greater than 2MB.',
        ];
    }
}
