@extends('layouts.guest')

@section('content')
    <x-auth-card :title="__('Verify Your Email Address')">
        @if (session('resent'))
            <div class="alert alert-success" role="status">
                {{ __('A fresh verification link has been sent to your email address.') }}
            </div>
        @endif

        <p class="auth-card__text">{{ __('Before proceeding, please check your email for a verification link.') }}
            {{ __('If you did not receive the email') }},</p>

        <form method="POST" action="{{ route('verification.resend') }}">
            @csrf
            <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('Click here to request another') }}</button>
        </form>
    </x-auth-card>
@endsection
