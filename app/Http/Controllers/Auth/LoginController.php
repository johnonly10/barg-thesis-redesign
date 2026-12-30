<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers {
        hasTooManyLoginAttempts as private accountIsLocked;
        incrementLoginAttempts as private countForAccount;
        sendLockoutResponse as private sendAccountLockoutResponse;
    }

    /**
     * Failed sign-ins from one address, over all accounts. Successful ones do not count and do not reset it.
     * A whole campus can share one address, so the limit is far above normal use.
     */
    private const FAILURES_PER_ADDRESS = 50;
    private const ADDRESS_SECONDS = 600;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    protected function hasTooManyLoginAttempts(Request $request)
    {
        return $this->addressIsLocked($request) || $this->accountIsLocked($request);
    }

    protected function incrementLoginAttempts(Request $request)
    {
        $this->countForAccount($request);
        $this->limiter()->hit($this->addressKey($request), self::ADDRESS_SECONDS);
    }

    protected function sendLockoutResponse(Request $request)
    {
        if (! $this->addressIsLocked($request)) {
            return $this->sendAccountLockoutResponse($request);
        }

        $minutes = (int) ceil($this->limiter()->availableIn($this->addressKey($request)) / 60);

        throw ValidationException::withMessages([
            $this->username() => "Too many failed sign-ins from your network. Please try again in {$minutes} minute(s).",
        ])->status(Response::HTTP_TOO_MANY_REQUESTS);
    }

    private function addressIsLocked(Request $request): bool
    {
        return $this->limiter()->tooManyAttempts($this->addressKey($request), self::FAILURES_PER_ADDRESS);
    }

    private function addressKey(Request $request): string
    {
        return 'login-failures|' . $request->ip();
    }
}
