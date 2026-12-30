{{-- Photo of the campus beside the form of the sign-in, registration and password pages. --}}
@props(['title', 'text' => null])

@section('title', $title)

<main class="auth-page">
    <div class="auth-page__photo" aria-hidden="true"></div>
    <div {{ $attributes->class('auth-card') }}>
        <h1>{{ $title }}</h1>
        @if ($text)
            <p class="auth-card__text">{{ $text }}</p>
        @endif
        <x-flash />
        {{ $slot }}
    </div>
</main>
