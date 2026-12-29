<?php

namespace App\Http\Requests\Admin;

use App\Exceptions\ActionNotAllowedException;
use App\Models\QualificationApproval;
use Illuminate\Contracts\Validation\Validator;

class UpdateQualificationRequest extends AdminRequest
{
    private ?QualificationApproval $qualification = null;

    public function qualification(): QualificationApproval
    {
        return $this->qualification ??= QualificationApproval::find($this->route('id'))
            ?? throw new ActionNotAllowedException(['error' => 'Qualification approval not found.'], 404);
    }

    /**
     * Only a pending qualification can still be decided.
     */
    protected function prepareForValidation(): void
    {
        if ($this->qualification()->status !== 'pending') {
            throw new ActionNotAllowedException([
                'error' => 'Status cannot be changed from ' . $this->qualification()->status,
                'current_status' => $this->qualification()->status,
                'allowed_statuses' => [],
            ], 422);
        }
    }

    public function rules(): array
    {
        return ['status' => ['required', 'in:approved,canceled']];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new ActionNotAllowedException(['error' => 'Validation failed.', 'errors' => $validator->errors()], 422);
    }
}
