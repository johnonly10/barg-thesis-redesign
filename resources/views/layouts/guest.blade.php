{{-- Public site: home, shop, facilities, information and sign-in pages. The navigation adapts to the signed-in user. --}}
@extends('layouts.app')

@section('fonts')
    {{-- Soft change between pages. Inline, because the browser decides before the stylesheets have arrived. --}}
    <style>@@media (prefers-reduced-motion: no-preference) { @@view-transition { navigation: auto; } }</style>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('font-awesome-6-pro-main/css/all.min.css') }}">
@endsection

@section('layout-styles')
    @vite('resources/css/user.css')
@endsection

@section('body')
    <x-navigation.navbar />

    <div id="content" class="main-content">
        @yield('content')
    </div>

    @include('layouts.partials.site-footer')
    @include('layouts.partials.shop-dialogs')
    @if (config('services.analytics.ga4_id') || config('services.analytics.clarity_id'))
        @include('layouts.partials.analytics')
    @endif

    <button type="button" class="go-top" id="goTop" aria-label="Back to top" hidden>
        <i class="fa-solid fa-chevron-up" aria-hidden="true"></i>
    </button>
@endsection

@section('layout-scripts')
    @vite('resources/js/user.js')
@endsection
