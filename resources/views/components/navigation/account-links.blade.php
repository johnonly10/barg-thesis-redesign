{{--
    Links of the signed-in user, used by the account menu, the profile menu and the menu on phones.
    An administrator sees the customer pages only in the account menu; `panel` shows the link to the admin panel instead.
--}}
@props(['linkClass' => 'dropdown-item', 'panel' => false])

@php
    $isCustomer = Auth::user()->utype === 'USR';
    $links = $panel && !$isCustomer
        ? [['Admin Panel', 'admin.index', 'fa-gauge', []]]
        : array_filter([
            $isCustomer ? ['Dashboard', 'user.index', 'fa-gauge', ['user.index']] : null,
            $isCustomer ? ['Account', 'user.profile', 'fa-user', ['user.profile*']] : null,
            $isCustomer ? ['Wishlist', 'user.wishlist', 'fa-heart', ['user.wishlist']] : null,
            ['Orders', 'user.orders', 'fa-bag-shopping', ['user.orders', 'user.order.details']],
            ['Order History', 'user.order.history', 'fa-clock-rotate-left', ['user.order.history']],
            ['Facility Reservation', 'user.reservations', 'fa-calendar-check', ['user.reservations', 'user.reservation_details']],
            ['Facility Reservation History', 'user.reservations_history', 'fa-calendar-days', ['user.reservations_history']],
        ]);
@endphp

@foreach ($links as [$label, $route, $icon, $active])
    <a href="{{ route($route) }}" @class([$linkClass, 'is-active' => request()->routeIs($active)])>
        <i class="fa-regular {{ $icon }}" aria-hidden="true"></i>{{ $label }}
    </a>
@endforeach

@if ($panel || $isCustomer)
    <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button type="submit" class="{{ $linkClass }}">
            <i class="fa-regular fa-arrow-right-from-bracket" aria-hidden="true"></i>Logout
        </button>
    </form>
@endif
