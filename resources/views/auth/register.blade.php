@extends('layouts.guest')

@section('content')
    <x-auth-card title="Register">
        <form method="POST" action="{{ route('register') }}" name="register-form" novalidate>
            @csrf
            <x-form.input name="name" label="Name" required autocomplete="name" autofocus />
            <x-form.input name="email" type="email" label="Email address" required autocomplete="email" />
            <x-form.input name="password" type="password" label="Password" required autocomplete="new-password" />
            <x-form.input name="password_confirmation" id="password-confirm" type="password" label="Confirm Password" required
                autocomplete="new-password" />

            <p class="auth-card__text">Your personal data will be used to support your experience throughout this website, to
                manage access to your account, and for other purposes described in our privacy policy.</p>

            <button class="btn btn-primary btn-lg w-100" type="submit">{{ __('Register') }}</button>
        </form>

        <p class="auth-card__foot">Already have an account? <a href="{{ route('login') }}">Sign In</a></p>
    </x-auth-card>
@endsection
