@extends('layouts.guest')

@section('content')
    <x-auth-card title="Login" text="Welcome back. Sign in to order and reserve.">
        <form method="POST" action="{{ route('login') }}" name="login-form" id="login-form" novalidate>
            @csrf
            <x-form.input name="email" type="email" label="Email address" required autocomplete="email" autofocus />
            <x-form.input name="password" type="password" label="Password" required autocomplete="current-password" />

            <div class="auth-card__row">
                <label class="checkbox-group" for="rememberMe">
                    <input type="checkbox" id="rememberMe" name="remember"> {{ __('Remember Me') }}
                </label>
                <a href="{{ route('password.request') }}">{{ __('Forgot Your Password?') }}</a>
            </div>

            <button class="btn btn-primary btn-lg w-100" type="submit">{{ __('Login') }}</button>
        </form>

        <p class="auth-card__divider"><span>Or</span></p>

        <a href="{{ url('auth/google') }}" class="btn btn-secondary btn-lg w-100">
            <img src="{{ asset('images/googleicon.svg') }}" alt="" width="20" height="20"> Sign in with Google
        </a>

        <p class="auth-card__foot">No account yet? <a href="{{ route('register') }}">Create Account</a></p>
    </x-auth-card>
@endsection
