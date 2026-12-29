{{-- Transparent navigation bar of the public site; behaviour in js/modules/site-header.js and site-search.js. --}}
@php
    $cartCount = (int) Cart::instance('cart')->count();
    $user = Auth::user();
@endphp

<header class="site-header" id="siteHeader">
    <div class="container site-header__bar">
        <a href="{{ route('home.index') }}" class="site-header__brand">
            <img src="{{ asset('images/logo/BaRG-logo.png') }}" alt="BaRG home" width="48" height="48">
        </a>

        <div class="site-header__middle">
            <nav class="site-nav" id="navMenu" aria-label="Main">
                @foreach (config('site.pages') as [$label, $route, $active])
                    <a href="{{ route($route) }}" @class(['site-nav__link', 'is-active' => request()->routeIs($active)])
                        @if (request()->routeIs($active)) aria-current="page" @endif><span>{{ $label }}</span></a>
                @endforeach

                {{-- The profile menu moves in here on phones. --}}
                <div class="site-nav__account">
                    @auth
                        <p class="site-nav__user">
                            <x-avatar :user="$user" width="40" height="40" alt="" />
                            <span><strong>{{ $user->name }}</strong>{{ $user->email }}</span>
                        </p>
                        <x-navigation.account-links link-class="site-nav__sublink" panel />
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary">Sign In</a>
                        <a href="{{ route('register') }}" class="btn btn-outline-primary">Create Account</a>
                    @endauth
                </div>
            </nav>

            <form class="site-search" id="siteSearch" role="search" action="{{ route('shop.index') }}" method="GET" inert
                data-url="{{ route('home.search') }}"
                data-product-url="{{ route('shop.product.details', ['product_slug' => ':slug']) }}"
                data-facility-url="{{ route('user.facilities.details', ['slug' => ':slug']) }}"
                data-product-images="{{ asset('uploads/products/thumbnails') }}"
                data-facility-images="{{ asset('storage/facilities') }}"
                data-product-fallback="{{ asset('images/logo/BaRG-logo.png') }}"
                data-facility-fallback="{{ asset('images/logo/BaRG-logo.png') }}">
                <input type="search" id="siteSearchInput" name="search" autocomplete="off"
                    placeholder="Search products or facilities" aria-label="Search products or facilities"
                    aria-controls="siteSearchResults">
                <ul class="site-search__results" id="siteSearchResults" aria-live="polite"></ul>
            </form>
        </div>

        <div class="site-header__tools">
            <button type="button" class="nav-icon" id="searchToggle" aria-label="Search" aria-expanded="false"
                aria-controls="siteSearch">
                <i class="fa-regular fa-magnifying-glass" aria-hidden="true"></i>
                <i class="fa-regular fa-xmark" aria-hidden="true"></i>
            </button>

            <a href="{{ route('cart.index') }}" class="nav-icon" aria-label="Shopping cart" data-cart-link>
                <i class="fa-regular fa-bag-shopping" aria-hidden="true"></i>
                <span class="count-badge" data-cart-count @if (!$cartCount) hidden @endif>{{ $cartCount }}</span>
            </a>

            @if ($user?->utype === 'USR')
                <x-notification-dropdown button-class="nav-icon" />
            @endif

            <div class="dropdown site-header__profile">
                <button type="button" @class(['nav-icon', 'nav-icon--avatar' => $user]) data-bs-toggle="dropdown"
                    aria-expanded="false" aria-label="{{ $user ? 'Profile menu' : 'Sign in or create an account' }}">
                    @if ($user)
                        <x-avatar :user="$user" width="38" height="38" alt="" />
                    @else
                        <i class="fa-regular fa-user" aria-hidden="true"></i>
                    @endif
                </button>
                <div class="dropdown-menu dropdown-menu-end menu-dropdown">
                    @if ($user)
                        <p class="menu-dropdown__user"><strong>{{ $user->name }}</strong>{{ $user->email }}</p>
                        <x-navigation.account-links panel />
                    @else
                        <a href="{{ route('login') }}" class="dropdown-item">
                            <i class="fa-regular fa-arrow-right-to-bracket" aria-hidden="true"></i>Sign In
                        </a>
                        <a href="{{ route('register') }}" class="dropdown-item">
                            <i class="fa-regular fa-user-plus" aria-hidden="true"></i>Create Account
                        </a>
                    @endif
                </div>
            </div>

            <button type="button" class="nav-icon nav-toggle" id="navToggle" aria-label="Menu" aria-expanded="false"
                aria-controls="navMenu">
                <span class="nav-toggle__lines" aria-hidden="true"></span>
            </button>
        </div>
    </div>
</header>
