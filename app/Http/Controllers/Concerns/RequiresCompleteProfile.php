<?php

namespace App\Http\Controllers\Concerns;

use App\Helpers\ProfileHelper;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

trait RequiresCompleteProfile
{
    /**
     * Customers must fill in their profile first. Returns the redirect, or null when they may continue.
     */
    protected function redirectIfProfileIncomplete(User $user, string $message = 'Please complete your profile to proceed with the checkout.'): ?RedirectResponse
    {
        if ($user->utype !== User::TYPE_USER || ! ProfileHelper::isProfileIncomplete($user)) {
            return null;
        }

        return redirect()->route('user.profile', ['swal' => 1])->with(['message' => $message]);
    }
}
