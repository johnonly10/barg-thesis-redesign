<?php

namespace App\Http\Requests\Admin;

class UpdateOrderStatusRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'order_id' => 'required|exists:orders,id',
            'canceled_reason' => 'required|string|max:500',
            // Picking up happens with the payment, and a canceled order stays canceled.
            'order_status' => 'required|in:canceled',
        ];
    }
}
