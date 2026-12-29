<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

/**
 * Stock-in, stock-out or a counted quantity of one product. Only admins change stock, directors only read.
 */
class ChangeStockRequest extends AdminRequest
{
    protected $errorBag = 'stock';

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'type' => 'required|in:stock_in,stock_out,adjustment',
            'variant_id' => [
                Rule::requiredIf($product->attributeValues()->exists()),
                'nullable',
                Rule::exists('product_attribute_values', 'id')->where('product_id', $product->id)->whereNull('deleted_at'),
            ],
            'quantity' => ['required', 'integer', $this->input('type') === 'adjustment' ? 'min:0' : 'min:1', 'max:1000000'],
            'reason' => 'required|string|max:255',
            'reference' => 'nullable|string|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'variant_id.required' => 'Please choose the variant.',
            'reason.required' => 'Please write why the stock changes. It is kept in the history.',
        ];
    }
}
