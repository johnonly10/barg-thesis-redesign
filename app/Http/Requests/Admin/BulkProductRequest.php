<?php

namespace App\Http\Requests\Admin;

class BulkProductRequest extends AdminRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'action' => 'required|in:archive,feature,unfeature',
            'ids' => 'required|array|min:1|max:500',
            'ids.*' => 'integer|exists:products,id',
        ];
    }
}
