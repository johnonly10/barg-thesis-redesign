<?php

namespace App\Http\Requests\Admin;

use App\Models\Addon;

class UpdateAddonRequest extends StoreAddonRequest
{
    private ?Addon $addon = null;

    protected function prepareForValidation(): void
    {
        $this->addon();
    }

    public function addon(): Addon
    {
        return $this->addon ??= Addon::findOrFail($this->route('id'));
    }

    public function rules(): array
    {
        return $this->sharedRules() + ['capacity' => 'nullable|integer|min:1'];
    }
}
