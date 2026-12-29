@extends('layouts.guest')

@section('content')
    <x-auth-card :title="__('Confirm Password')" :text="__('Please confirm your password before continuing.')">
        <form method="POST" action="{{ route('password.confirm') }}">
            @csrf
            <x-form.input name="password" type="password" :label="__('Password')" required autocomplete="current-password" />
            <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('Confirm Password') }}</button>
        </form>

        <p class="auth-card__foot"><a href="{{ route('password.request') }}">{{ __('Forgot Your Password?') }}</a></p>
    </x-auth-card>
@endsection
