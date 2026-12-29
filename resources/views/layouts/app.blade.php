{{--
    HTML document shared by every role. Pages never extend it directly, they extend the layout of their audience:
    layouts.guest (public site), layouts.customer (account of a customer) or layouts.admin (administrators and directors).
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="author" content="barg unit">
    @hasSection('description')
        <meta name="description" content="@yield('description')">
    @endif
    @auth
        <meta name="user-id" content="{{ Auth::user()->id }}">
        <meta name="user-role" content="{{ Auth::user()->utype }}">
    @endauth

    <title>@hasSection('title')@yield('title') | @endif{{ config('app.name', 'Business and Resource Generation') }}</title>
    <link rel="shortcut icon" href="{{ asset('images/logo/BaRG-logo.png') }}" type="image/x-icon">

    @yield('fonts')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/2.1.4/toastr.min.css">
    @yield('layout-styles')
    @stack('styles')

    {{-- Libraries that the page scripts use as globals. Page scripts are modules, so they run after these. --}}
    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/2.1.4/toastr.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
    <a class="skip-link" href="#content">Skip to content</a>

    @yield('body')

    @yield('layout-scripts')
    @stack('scripts')
</body>

</html>
