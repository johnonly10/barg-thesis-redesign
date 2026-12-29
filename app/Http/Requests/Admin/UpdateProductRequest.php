<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends StoreProductRequest
{
    private ?Product $product = null;

    /**
     * An unknown product must answer with 404 before the form is validated.
     */
    protected function prepareForValidation(): void
    {
        $this->product();
    }

    public function product(): Product
    {
        return $this->product ??= Product::findOrFail($this->input('id'));
    }

    public function rules(): array
    {
        return [
            'quantity' => $this->hasVariants() ? 'nullable' : 'required|integer|min:0',
            'featured' => 'required|boolean',
            'sku' => ['nullable', 'string', 'max:60', Rule::unique('products', 'sku')->ignore($this->product()->id)],
            'image' => 'nullable|image|mimes:png,jpg,jpeg|max:5120',
        ] + $this->sharedRules();
    }

    public function hasVariants(): bool
    {
        return ! empty($this->variant_name) && is_array($this->variant_name);
    }

    /**
     * Columns that are copied to the product as submitted.
     */
    public function productAttributes(): array
    {
        return $this->except([
            'image',
            'images',
            'variant_name',
            'product_attribute_id',
            'variant_price',
            'variant_quantity',
            'variant_description',
            'existing_variant_ids',
            'removed_variant_ids',
            'removed_images',
            'archived_variant_ids',
        ]);
    }
}
