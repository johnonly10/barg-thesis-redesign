@extends('layouts.guest')

@section('content')
    <x-auth-card title="Set Your Password">
        <div class="alert alert-warning">
            <i class="fa fa-exclamation-triangle mt-1" aria-hidden="true"></i>
            <div>The password you set here will be used <strong>only for this system</strong>. It will <strong>not
                overwrite</strong> your original institutional or personal account password.</div>
        </div>
        <form method="POST" action="{{ route('password.set') }}" novalidate>
            @csrf
            <x-form.input name="password" type="password" label="New Password" required autocomplete="new-password" />
            <x-form.input name="password_confirmation" type="password" label="Confirm Password" required
                autocomplete="new-password" onpaste="return false" />
            <button class="btn btn-primary btn-lg w-100" type="submit">{{ __('Set Password') }}</button>
        </form>
    </x-auth-card>
@endsection
