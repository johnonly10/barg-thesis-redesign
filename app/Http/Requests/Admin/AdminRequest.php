<?php

namespace App\Http\Requests\Admin;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base request of the admin panel. Mirrors the AuthAdmin middleware so that a
 * request class stays protected even when it is reused on another route.
 */
abstract class AdminRequest extends FormRequest
{
    public function authorize(): bool|Response
    {
        return $this->user()?->canAccessAdminPanel() ?? false;
    }

    abstract public function rules(): array;
}
