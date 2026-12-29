<?php

namespace App\Http\Requests\Admin;

use App\Models\Promotion;
use Carbon\Carbon;
use Illuminate\Validation\Rule;

class StorePromotionRequest extends AdminRequest
{
    /** The dates of the form are in local time. */
    public const TIMEZONE = 'Asia/Manila';

    private const COUPON_FIELDS = ['code', 'min_spend', 'first_order_only', 'min_orders', 'usage_limit', 'per_user_limit'];

    protected function prepareForValidation(): void
    {
        $this->merge(['code' => $this->filled('code') ? strtoupper(trim($this->input('code'))) : null]);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'kind' => ['required', Rule::in(array_keys(Promotion::KINDS))],
            'code' => ['nullable', 'required_if:kind,coupon', 'alpha_dash', 'max:40', Rule::unique('promotions')->ignore($this->route('promotion'))],
            'discount_type' => 'required|in:percent,fixed',
            'value' => ['required', 'numeric', 'gt:0', $this->input('discount_type') === 'percent' ? 'max:100' : 'max:99999999'],
            'min_spend' => 'nullable|numeric|min:0',
            'min_orders' => 'nullable|integer|min:1',
            'usage_limit' => 'nullable|integer|min:1',
            'per_user_limit' => 'nullable|integer|min:1',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after:' . ($this->filled('starts_at') ? 'starts_at' : 'now'),
            'products' => ['array', Rule::when($this->input('kind') === 'bundle', 'min:2')],
            'products.*' => 'integer|exists:products,id',
        ];
    }

    public function messages(): array
    {
        return [
            'code.required_if' => 'A coupon needs a code.',
            'products.min' => 'A bundle needs at least two products.',
        ];
    }

    public function promotionData(): array
    {
        $data = collect($this->validated())->except('products')->merge([
            'first_order_only' => $this->boolean('first_order_only'),
            'is_active' => $this->boolean('is_active'),
            'is_featured' => $this->boolean('is_featured'),
            'starts_at' => $this->localTime('starts_at'),
            'ends_at' => $this->localTime('ends_at'),
        ]);

        // Rules of a coupon have no meaning for a sale or bundle.
        if ($data['kind'] !== 'coupon') {
            $data = $data->merge(array_fill_keys(self::COUPON_FIELDS, null))->put('first_order_only', false);
        }

        return $data->all();
    }

    public function productIds(): array
    {
        return $this->input('kind') === 'coupon' ? [] : $this->validated('products', []);
    }

    private function localTime(string $field): ?Carbon
    {
        return $this->filled($field) ? Carbon::parse($this->input($field), self::TIMEZONE)->utc() : null;
    }
}
