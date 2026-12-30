<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\Request;

class ForgotPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset emails and
    | includes a trait which assists in sending these notifications from
    | your application to your users. Feel free to explore this trait.
    |
    */

    use SendsPasswordResetEmails;

    public function __construct()
    {
        $this->middleware('throttle:accounts')->only('sendResetLinkEmail');
    }

    /**
     * The answer is always the same, so that nobody can find out which e-mails have an account.
     */
    public function sendResetLinkEmail(Request $request)
    {
        $this->validateEmail($request);
        $credentials = $this->credentials($request);

        // After the answer, because sending takes longer than finding no account.
        defer(fn () => $this->broker()->sendResetLink($credentials));

        return back()->with('status', 'If this e-mail address has an account, we sent a link to set a new password. Please also check your spam folder.');
    }
}
