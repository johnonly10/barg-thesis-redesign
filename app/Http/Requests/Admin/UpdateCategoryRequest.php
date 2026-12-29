<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Support\Str;

class UpdateCategoryRequest extends StoreCategoryRequest
{
    public function rules(): array
    {
        return ['image' => 'mimes:png,jpg,jpeg|max:2048'] + parent::rules();
    }

    public function messages(): array
    {
        return [];
    }

    protected function slugIsTaken(): bool
    {
        return Category::where('slug', Str::slug($this->name))
            ->where('id', '!=', $this->id)
            ->exists();
    }
}
