<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class UpdateCourseRequest extends StoreCourseRequest
{
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('courses', 'code')->ignore($this->route('course'))],
        ] + parent::rules();
    }
}
