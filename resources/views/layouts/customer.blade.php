{{-- Account of a customer: the public site with a banner and the account menu. Pages fill the "account" section. --}}
@extends('layouts.guest')

@section('content')
    <x-header :title="$title" :breadcrumbs="$breadcrumbs" />

    <main class="container account">
        <aside class="account__side">
            <x-navigation.account-nav />
        </aside>

        <section class="account__content">
            @isset($text)
                <p class="account__intro">{{ $text }}</p>
            @endisset
            <x-flash />
            @yield('account')
        </section>
    </main>
@endsection
