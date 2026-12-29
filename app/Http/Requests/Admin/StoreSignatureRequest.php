<?php

namespace App\Http\Requests\Admin;

class StoreSignatureRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'position' => 'required|string|max:255',
            'category' => 'required|in:facility,product',
            'report_type' => 'required|in:sales,product,inventory,users,all',
            'label' => 'required|string|max:255',
            'is_active' => 'nullable|boolean',
            'is_archived' => 'nullable|boolean',
        ];
    }

    public function signatureData(): array
    {
        return array_merge($this->validated(), [
            'is_active' => $this->has('is_active') ? 1 : 0,
            'is_archived' => $this->has('is_archived') ? 1 : 0,
        ]);
    }
}
