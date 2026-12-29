@extends('layouts.guest')

@section('content')
    <x-header :title="last($breadcrumbs)['label']" :breadcrumbs="$breadcrumbs" />

    <main class="container page-section">
        <form name="contact-us-form" action="{{ route('home.contact.store') }}" method="POST" class="wg-box contact-form" novalidate>
            @csrf
            <div>
                <h2>Get In Touch</h2>
                @auth
                    <p>Messages today: {{ $messagesToday }}/{{ $dailyLimit }}</p>
                @endauth
            </div>

            <x-flash />

            @if ($limitReached)
                <div class="alert alert-warning mb-0">
                    You have reached your daily limit of {{ $dailyLimit }} messages. Please try again tomorrow.
                </div>
            @endif

            <div>
                <x-form.input name="name" id="contact_us_name" label="Name" :value="$user?->name" readonly />
                <x-form.input name="phone" id="contact_us_phone" label="Phone" :value="$user?->phone_number" :readonly="(bool) $user" />
                <x-form.input name="email" type="email" id="contact_us_email" label="Email address" :value="$user?->email"
                    :readonly="(bool) $user" />

                <div class="field-group">
                    <label class="form-label" for="contact_us_message">Your Message <span class="required-asterisk">*</span></label>
                    <textarea @class(['form-control', 'is-invalid' => $errors->has('message')]) name="message" id="contact_us_message"
                        placeholder="Write your message here" required>{{ old('message') }}</textarea>
                    @error('message')
                        <p class="error-message" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" id="submit_button" class="btn btn-primary btn-lg w-100" @disabled($limitReached)>
                    {{ $limitReached ? 'Daily Limit Reached' : 'Submit' }}
                </button>
            </div>
        </form>
    </main>
@endsection

@if ($errors->has('no_account'))
    @push('scripts')
        @pageData(['message' => $errors->first('no_account'), 'loginUrl' => route('login')])
        @vite('resources/js/pages/shared/contact.js')
    @endpush
@endif
