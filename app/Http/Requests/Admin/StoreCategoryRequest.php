<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Str;

class StoreCategoryRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required',
            'image' => 'required|mimes:png,jpg,jpeg|max:2048',
            'parent_id' => 'nullable|exists:categories,id',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The category name is required.',
            'image.required' => 'The category image is required.',
            'image.max' => 'Please upload an image that is 2MB or smaller.',
            'parent_id.exists' => 'The selected parent category does not exist.',
        ];
    }

    /**
     * Two names may differ in spelling and still share a slug, so uniqueness is checked on the slug.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isEmpty() && $this->slugIsTaken()) {
                    $validator->errors()->add('name', 'A category with this name already exists. Please use a different name.');
                }
            },
        ];
    }

    protected function slugIsTaken(): bool
    {
        return Category::where('slug', Str::slug($this->name))->exists();
    }
}
