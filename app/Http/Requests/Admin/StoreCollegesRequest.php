<?php

namespace App\Http\Requests\Admin;

/**
 * The form creates several colleges at once.
 */
class StoreCollegesRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'colleges' => 'required|array',
            'colleges.*.name' => 'required|string|max:255|unique:colleges,name',
            'colleges.*.code' => 'required|string|max:10|unique:colleges,code',
        ];
    }

    public function messages(): array
    {
        return [
            'colleges.*.name.unique' => 'The college name ":input" already exists.',
            'colleges.*.code.unique' => 'The college code ":input" already exists.',
        ];
    }
}
