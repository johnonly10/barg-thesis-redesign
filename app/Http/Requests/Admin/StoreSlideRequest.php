<?php

namespace App\Http\Requests\Admin;

class StoreSlideRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'tagline' => 'required',
            'title' => 'required',
            'subtitle' => 'required',
            'link' => 'required',
            'status' => 'required',
            'image' => 'required|mimes:png,jpg,jpeg|max:2048',
        ];
    }
}
