<?php

namespace App\Http\Requests\Shared;

use App\Helpers\ProfileHelper;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreContactRequest extends FormRequest
{
    public const MAX_MESSAGES_PER_DAY = 3;

    /**
     * Guests see a friendly error on the form instead of a 403 page.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(redirect()->back()->withErrors([
            'no_account' => 'You need to log in to send a message.',
        ]));
    }

    protected function prepareForValidation(): void
    {
        $user = $this->user();

        if ($user?->utype === User::TYPE_USER && ProfileHelper::isProfileIncomplete($user)) {
            throw new HttpResponseException(redirect()->route('user.profile', ['swal' => 1])->with([
                'message' => 'Your profile information is incomplete. Please update your profile (name, email, and phone number) to send a message.',
            ]));
        }
    }

    public function rules(): array
    {
        return ['message' => 'required|max:65535'];
    }

    public function messages(): array
    {
        return [
            'message.required' => 'The message field is required.',
            'message.max' => 'The message must not exceed 65535 characters.',
        ];
    }

    public function hasReachedDailyLimit(): bool
    {
        return $this->user()->contacts()->whereDate('created_at', today())->count() >= self::MAX_MESSAGES_PER_DAY;
    }
}
