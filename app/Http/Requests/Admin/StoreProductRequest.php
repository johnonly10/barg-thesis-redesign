<?php

namespace App\Http\Requests\Admin;

class StoreProductRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'slug' => 'unique:products,slug',
            'sku' => 'nullable|string|max:60|unique:products,sku',
            'image' => 'required|image|mimes:png,jpg,jpeg|max:5120',
        ] + $this->sharedRules();
    }

    public function messages(): array
    {
        return [
            'image.required' => 'Main product image is required.',
            'image.image' => 'The file must be an image.',
            'image.mimes' => 'The image must be a file of type: png, jpg, jpeg.',
            'image.max' => 'The image size must not exceed 5MB.',
            'images.*.image' => 'All gallery files must be images.',
            'images.*.mimes' => 'Gallery images must be files of type: png, jpg, jpeg.',
            'images.*.max' => 'Each gallery image must not exceed 5MB.',
            'sku.unique' => 'Another product already uses this SKU.',
            'category_id.integer' => 'Please select a valid category.',
            'reorder_quantity.required' => 'Reorder Quantity is required.',
            'outofstock_quantity.required' => 'Out of Stock Quantity is required.',
        ];
    }

    public function hasVariants(): bool
    {
        return $this->filled('variant_name')
            && $this->filled('product_attribute_id')
            && $this->filled('variant_price')
            && $this->filled('variant_quantity');
    }

    protected function sharedRules(): array
    {
        $hasVariants = $this->hasVariants();

        return [
            'name' => 'required',
            'short_description' => 'required',
            'description' => 'required',
            'price' => $hasVariants ? 'nullable' : 'required|numeric',
            'quantity' => $hasVariants ? 'nullable' : 'required|integer',
            'featured' => 'required',
            'images.*' => 'nullable|image|mimes:png,jpg,jpeg|max:5120',
            'category_id' => 'required|integer|exists:categories,id',
            'reorder_quantity' => 'required|integer|min:0',
            'outofstock_quantity' => 'nullable|integer|min:0',
            'variant_description.*' => 'nullable|string|max:1000',
        ];
    }
}
