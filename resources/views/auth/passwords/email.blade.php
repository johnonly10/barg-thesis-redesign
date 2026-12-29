@extends('layouts.guest')

@section('content')
    <x-auth-card :title="__('Reset Password')" text="Enter your email address and we will send you a link to set a new password.">
        <form method="POST" action="{{ route('password.email') }}" novalidate>
            @csrf
            <x-form.input name="email" type="email" label="Email Address" required autocomplete="email" autofocus />
            <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('Send Password Reset Link') }}</button>
        </form>
    </x-auth-card>
@endsection
