{{-- Panel of administrators and directors; the sidebar shows each of them only their own pages. --}}
@extends('layouts.app')

@section('fonts')
    <link rel="stylesheet" href="{{ asset('assets/font/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/icon/style.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
@endsection

@section('layout-styles')
    @vite('resources/css/admin.css')
@endsection

@section('body')
    <script>
        // Before the page is drawn, so that the sidebar does not jump.
        if (localStorage.getItem('admin.sidebar') === 'collapsed') {
            document.documentElement.classList.add('sidebar-collapsed');
        }
    </script>

    <x-navigation.sidebar />
    <div class="sidebar-backdrop"></div>

    <div class="layout">
        @include('layouts.partials.admin-topbar')

        <main class="main-content" id="content">
            <x-flash />
            @yield('content')
        </main>
    </div>
@endsection

@section('layout-scripts')
    <script defer src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    @vite('resources/js/admin.js')
@endsection
