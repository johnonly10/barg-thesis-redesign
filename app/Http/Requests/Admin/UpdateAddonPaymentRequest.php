<?php

namespace App\Http\Requests\Admin;

use App\Exceptions\ActionNotAllowedException;
use App\Models\AddonPayment;
use Illuminate\Contracts\Validation\Validator;

class UpdateAddonPaymentRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'status' => 'required|in:unpaid,downpayment,paid,forfeit,refunded',
            'payment_received' => 'nullable|numeric|min:0',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new ActionNotAllowedException([
            'success' => false,
            'message' => 'Validation failed.',
            'errors' => $validator->errors(),
        ], 422);
    }

    public function addonPayment(): AddonPayment
    {
        return AddonPayment::find($this->route('id'))
            ?? throw new ActionNotAllowedException(['success' => false, 'message' => 'Addon payment not found.'], 404);
    }
}
