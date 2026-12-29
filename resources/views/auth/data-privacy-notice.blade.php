@extends('layouts.guest')

@section('content')
    <x-auth-card title="Data Privacy Notice" class="auth-card--wide"
        text="Please review and accept our policy to continue using the service.">
        <div class="auth-card__logos">
            <img src="{{ asset('images/logo.png') }}" alt="CvSU" height="56">
            <img src="{{ asset('images/logo/BaRG-logo.png') }}" alt="BaRG" height="56">
        </div>

        <div class="policy" tabindex="0">
            @if (isset($policy) && $policy->content)
                {!! $policy->content !!}
            @else
                <p>
                    We are committed to protecting your personal data and respecting your privacy. This
                    Data
                    Privacy Notice explains how we collect, use, and safeguard your information when you
                    use
                    our services.
                </p>
                <h6>Information We Collect</h6>
                <p>
                    We may collect personal information such as your name, email address, contact
                    details,
                    and payment information when you register for an account or make a purchase.
                </p>
                <h6>How We Use Your Information</h6>
                <p>
                    Your information is used to provide and improve our services, process transactions,
                    communicate with you, and comply with legal obligations. We do not sell or rent your
                    personal data to third parties.
                </p>
                <h6>Data Security</h6>
                <p>
                    We implement appropriate security measures to protect your personal data from
                    unauthorized access, alteration, disclosure, or destruction. However, no method of
                    transmission over the internet is completely secure.
                </p>
                <h6>Your Rights</h6>
                <p>
                    You have the right to access, correct, or delete your personal data. You may also
                    object
                    to or restrict certain processing of your data. To exercise these rights, please
                    contact
                    us.
                </p>
            @endif
        </div>

        <form method="POST" action="{{ route('data-privacy.accept') }}">
            @csrf
            <label class="checkbox-group" for="accept_terms">
                <input type="checkbox" name="accept_terms" id="accept_terms" required>
                <span>I agree to the Terms of Service and the
                    <a href="{{ route('data-privacy.notice') }}" target="_blank">Privacy Policy</a>.</span>
            </label>
            @error('accept_terms')
                <p class="error-message" role="alert">{{ $message }}</p>
            @enderror

            <button type="submit" class="btn btn-primary btn-lg w-100 mt-3">Accept and Continue</button>
        </form>
    </x-auth-card>
@endsection
