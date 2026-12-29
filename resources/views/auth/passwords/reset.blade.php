@extends('layouts.guest')

@section('content')
    <x-auth-card :title="__('Reset Password')">
        <form method="POST" action="{{ route('password.update') }}" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-form.input name="email" type="email" :label="__('Email Address')" :value="$email" required autocomplete="email" autofocus />
            <x-form.input name="password" type="password" label="New Password" required autocomplete="new-password" />
            <x-form.input name="password_confirmation" type="password" label="Confirm Password" required
                autocomplete="new-password" />
            <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('Reset Password') }}</button>
        </form>
    </x-auth-card>
@endsection
