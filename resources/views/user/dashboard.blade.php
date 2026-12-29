@extends('layouts.customer', [
    'title' => last($breadcrumbs)['label'],
    'text' => 'Hello, ' . Auth::user()->name . '. Here is what is happening with your orders and reservations.',
])

@section('account')
    <div class="stat-grid">
        <x-stat-card label="Active orders" :value="$activeOrders" icon="fa-regular fa-bag-shopping" />
        <x-stat-card label="Picked-up orders" :value="$pickedUpOrders" icon="fa-regular fa-circle-check" tone="success" />
        <x-stat-card label="Active reservations" :value="$activeReservations" icon="fa-regular fa-calendar-check" tone="info" />
        <x-stat-card label="Completed reservations" :value="$completedReservations" icon="fa-regular fa-flag-checkered" tone="success" />
    </div>

    <div class="quick-actions">
        <a href="{{ route('shop.index') }}" class="btn btn-primary">Browse Products</a>
        <a href="{{ route('user.facilities.index') }}" class="btn btn-secondary">Reserve a Facility</a>
        <a href="{{ route('user.profile') }}" class="btn btn-secondary">Account Details</a>
    </div>

    @if ($offers->isNotEmpty() || $rewards->isNotEmpty())
        <div class="wg-box">
            <h2>Your Offers</h2>
            <ul class="offers">
                @foreach ($offers as $offer)
                    <li>
                        <span><strong>{{ $offer->valueLabel() }}</strong> {{ $offer->name }}
                            @if ($offer->min_spend) · from ₱{{ number_format($offer->min_spend, 2) }} @endif</span>
                        <button type="button" class="promo__code" data-copy="{{ $offer->code }}" aria-label="Copy code {{ $offer->code }}">{{ $offer->code }} <i class="fa-regular fa-copy" aria-hidden="true"></i></button>
                    </li>
                @endforeach
                @foreach ($rewards as $reward)
                    <li>
                        <span><strong>{{ $reward['promotion']->valueLabel() }}</strong> {{ $reward['promotion']->name }}</span>
                        <span>{{ $reward['orders'] }} of {{ $reward['promotion']->min_orders }} orders
                            <progress max="{{ $reward['promotion']->min_orders }}" value="{{ $reward['orders'] }}"></progress></span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="wg-box">
        <div class="panel-heading">
            <h2>Recent Orders</h2>
            <a href="{{ route('user.orders') }}">View all</a>
        </div>
        @forelse ($orders as $order)
            <a class="recent-row" href="{{ route('user.order.details', $order->id) }}">
                <span><strong>Order #{{ $order->id }}</strong>
                    <small>{{ $order->created_at->format('M d, Y') }} · {{ $order->order_items_count }} {{ Str::plural('item', $order->order_items_count) }}</small></span>
                <span class="amount">₱{{ number_format($order->total, 2) }}</span>
                <x-status-badge :status="$order->status" />
            </a>
        @empty
            <x-empty-state icon="fas fa-shopping-bag" title="No Orders Yet" text="Your latest orders will be listed here." />
        @endforelse
    </div>

    <div class="wg-box">
        <div class="panel-heading">
            <h2>Recent Reservations</h2>
            <a href="{{ route('user.reservations') }}">View all</a>
        </div>
        @forelse ($reservations as $payment)
            <a class="recent-row" href="{{ route('user.reservation_details', ['payment_id' => $payment->id]) }}">
                <span><strong>{{ $payment->availability?->facility?->name }}</strong>
                    <small>{{ $payment->reservation_range }}</small></span>
                <span class="amount">₱{{ number_format($payment->total_price, 2) }}</span>
                <x-status-badge :status="$payment->status" />
            </a>
        @empty
            <x-empty-state icon="fas fa-calendar-times" title="No Reservations Yet" text="Your latest reservations will be listed here." />
        @endforelse
    </div>
@endsection
