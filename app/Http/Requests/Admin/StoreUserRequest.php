<?php

namespace App\Http\Requests\Admin;

use App\Models\User;

class StoreUserRequest extends AdminRequest
{
    public function isAdminForm(): bool
    {
        return $this->form_type === 'admin';
    }

    public function rules(): array
    {
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email|ends_with:@cvsu.edu.ph',
            'phone_number' => 'nullable|string|regex:/^9\d{9}$/',
        ];

        if ($this->isAdminForm()) {
            return $rules + [
                'form_type' => 'required|in:admin',
                'sex' => 'required|in:male,female',
                'position' => 'required|string|max:255',
            ];
        }

        $student = $this->role === 'student' ? 'required' : 'nullable';
        $employee = $this->role === 'employee' ? 'required' : 'nullable';

        return $rules + [
            'role' => 'required|in:' . implode(',', User::ROLES),
            'year_level' => "$student|in:" . implode(',', User::YEAR_LEVELS),
            'college_id' => "$student|exists:colleges,id",
            'course_id' => "$student|exists:courses,id",
            'form_type' => 'nullable|in:user',
            'position' => "$employee|string|max:255",
        ];
    }

    public function messages(): array
    {
        return [
            'email.ends_with' => 'The email must be a @cvsu.edu.ph email address.',
            'phone_number.regex' => 'Phone number must start with 9 and be exactly 10 digits.',
            'year_level.required' => 'Year level is required for students.',
            'college_id.required' => 'College is required for students.',
            'course_id.required' => 'Course is required for students.',
            'position.required' => 'Position is required for employees and admins.',
        ];
    }
}
