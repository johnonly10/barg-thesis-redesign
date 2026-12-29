<?php

namespace App\Http\Requests\Admin;

class UpdateOrderStatusRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'order_id' => 'required|exists:orders,id',
            'canceled_reason' => 'required_if:order_status,canceled|string|max:500',
            'order_status' => 'required|in:reserved,canceled',
        ];
    }
}
