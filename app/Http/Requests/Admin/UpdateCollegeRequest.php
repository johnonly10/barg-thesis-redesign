<?php

namespace App\Http\Requests\Admin;

use App\Models\College;
use Illuminate\Validation\Rule;

class UpdateCollegeRequest extends AdminRequest
{
    private ?College $college = null;

    protected function prepareForValidation(): void
    {
        $this->college();
    }

    public function college(): College
    {
        return $this->college ??= College::findOrFail($this->route('id'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('colleges', 'name')->ignore($this->college())],
            'code' => ['required', 'string', 'max:10', Rule::unique('colleges', 'code')->ignore($this->college())],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'The college name ":input" already exists.',
            'code.unique' => 'The college code ":input" already exists.',
        ];
    }
}
