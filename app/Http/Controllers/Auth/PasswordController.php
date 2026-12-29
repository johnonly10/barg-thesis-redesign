<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SetPasswordRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Lets accounts created through Google choose their first password.
 */
class PasswordController extends Controller
{
    public function create()
    {
        $user = Auth::user();

        if ($user->password_set) {
            return redirect()->route('user.index')->with('info', 'Password is already set.');
        }

        if (is_null($user->email_verified_at)) {
            return redirect()->route('verification.notice');
        }

        return view('auth.passwords.set');
    }

    public function store(SetPasswordRequest $request)
    {
        $user = $request->user();
        $user->password = Hash::make($request->password);
        $user->password_set = true;
        $user->save();

        $request->session()->regenerate();

        return redirect()->route('user.profile')->with([
            'incomplete_profile' => true,
            'message' => 'Your password has been successfully updated. Please complete your profile to proceed.',
        ]);
    }
}
