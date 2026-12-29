<?php

namespace App\Http\Requests\Admin;

/**
 * Accepts a single position or a list of positions.
 */
class StorePositionRequest extends UpdatePositionRequest
{
    public function rules(): array
    {
        if (! $this->has('positions')) {
            return parent::rules();
        }

        return ['positions' => ['required', 'array', 'min:1']]
            + collect(parent::rules())->keyBy(fn ($rules, $field) => "positions.*.$field")->all();
    }

    public function positions(): array
    {
        return $this->validated('positions') ?? [$this->validated()];
    }
}
