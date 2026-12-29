<?php

namespace App\Http\Requests\Admin;

use App\Models\Order;

class CompleteOrderPaymentRequest extends AdminRequest
{
    private ?Order $order = null;

    /**
     * The amount is typed with thousands separators.
     */
    protected function prepareForValidation(): void
    {
        $this->order();
        $this->merge(['amount_paid' => str_replace(',', '', $this->amount_paid ?? '')]);
    }

    public function order(): Order
    {
        return $this->order ??= Order::findOrFail($this->route('order_id'));
    }

    public function rules(): array
    {
        return [
            'amount_paid' => ['required', 'numeric', function ($attribute, $value, $fail) {
                if ($value < $this->order()->total) {
                    $fail('The amount paid must be at least ₱' . number_format($this->order()->total, 2));
                }
            }],
        ];
    }
}
