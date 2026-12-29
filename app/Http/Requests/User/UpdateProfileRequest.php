<?php

namespace App\Http\Requests\User;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Role the form was filled in for.
     */
    public function selectedRole(): ?string
    {
        return $this->input('role', $this->user()->role);
    }

    public function rules(): array
    {
        $rules = [
            'phone_number' => 'required|numeric|digits:10',
            'sex' => 'required|in:male,female',
        ];

        if ($this->user()->role_change_allowed) {
            $rules['role'] = 'required|string|in:' . implode(',', User::ROLES);
        }

        return $rules + match ($this->selectedRole()) {
            'student' => [
                'year_level' => 'required|string|in:' . implode(',', User::YEAR_LEVELS),
                'college_id' => 'required|exists:colleges,id',
                'course_id' => 'required|exists:courses,id',
            ],
            'employee' => ['position_id' => 'required|exists:positions,id'],
            default => [],
        };
    }
}
