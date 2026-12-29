<?php

namespace App\Http\Requests\Admin;

/**
 * One course, or a list of courses of the same college.
 */
class StoreCourseRequest extends AdminRequest
{
    public function rules(): array
    {
        if ($this->has('courses')) {
            return [
                'courses' => 'required|array|min:1|max:50',
                'courses.*.name' => 'required|string|max:255',
                'courses.*.code' => 'required|string|max:50|distinct:ignore_case|unique:courses,code',
                'college_id' => 'required|exists:colleges,id',
            ];
        }

        return [
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50',
            'college_id' => 'required|exists:colleges,id',
        ];
    }

    public function messages(): array
    {
        return [
            'courses.*.name.required' => 'Every course needs a name.',
            'courses.*.code.required' => 'Every course needs a code.',
            'courses.*.code.distinct' => 'The course code ":input" is used more than once.',
            'courses.*.code.unique' => 'The course code ":input" already exists, so no course was saved.',
        ];
    }

    /** @return array<int, array{name: string, code: string, college_id: mixed}> */
    public function courses(): array
    {
        $values = $this->validated();

        return array_map(
            fn (array $course) => [
                'name' => $course['name'],
                'code' => isset($values['courses']) ? strtoupper($course['code']) : $course['code'],
                'college_id' => $values['college_id'],
            ],
            array_values($values['courses'] ?? [$values])
        );
    }
}
