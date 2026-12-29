<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends AdminRequest
{
    private ?User $account = null;

    protected function prepareForValidation(): void
    {
        $this->account();
    }

    public function account(): User
    {
        return $this->account ??= User::findOrFail($this->route('id'));
    }

    public function rules(): array
    {
        $isStudent = $this->account()->isStudent();

        return [
            'phone_number' => ['nullable', 'string', 'regex:/^9\d{9}$/'],
            'year_level' => $isStudent ? ['required', Rule::in(User::YEAR_LEVELS)] : ['nullable'],
            'college_id' => $isStudent ? ['required', 'exists:colleges,id'] : ['nullable'],
            'course_id' => $isStudent ? ['required', 'exists:courses,id'] : ['nullable'],
            'position_id' => [$this->account()->holdsPosition() ? 'required' : 'nullable', 'exists:positions,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone_number.regex' => 'Phone number must start with 9 and be exactly 10 digits.',
            'year_level.required' => 'Year level is required for students.',
            'college_id.required' => 'College is required for students.',
            'course_id.required' => 'Course is required for students.',
            'position_id.required' => 'Position is required for employees and admins.',
        ];
    }
}
