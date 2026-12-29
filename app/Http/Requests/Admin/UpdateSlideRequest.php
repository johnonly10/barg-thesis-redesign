<?php

namespace App\Http\Requests\Admin;

class UpdateSlideRequest extends StoreSlideRequest
{
    public function rules(): array
    {
        return ['image' => 'mimes:png,jpg,jpeg|max:2048'] + parent::rules();
    }
}
