@extends('layouts.guest')

@section('content')
    <x-header :title="last($breadcrumbs)['label']" :breadcrumbs="$breadcrumbs" />

    <main class="container page-section">
        <x-steps :steps="['Cart', 'Pick-up schedule', 'Confirmed']" :current="4" label="Checkout progress" />
        <section class="wg-box confirmation">
            <div class="empty-state">
                <div class="empty-icon confirmation__icon"><i class="fas fa-check" aria-hidden="true"></i></div>
                <h2>Your reservation is confirmed!</h2>
                <p>Thank you, {{ Auth::user()->name }}! Please proceed to the cashier on your reserved date and timeslot to pick
                    up your order. Kindly prepare the exact amount.</p>
            </div>

            <dl class="detail-list">
                <div><dt>Order Placed On</dt><dd>{{ $order->created_at->setTimezone('Asia/Manila')->format('F j, Y, g:i a') }}</dd></div>
                <div>
                    <dt>Reservation Date</dt>
                    <dd>{{ $order->reservation_date ? \Carbon\Carbon::parse($order->reservation_date)->format('F j, Y') : 'N/A' }}</dd>
                </div>
                <div><dt>Timeslot</dt><dd>{{ $order->time_slot ?? 'N/A' }}</dd></div>
            </dl>

            <h3>Order Details</h3>
            <dl class="price-list">
                @foreach ($order->orderItems as $item)
                    <div><dt>{{ $item->product->name }} x {{ $item->quantity }}</dt><dd>₱{{ number_format($item->price * $item->quantity, 2) }}</dd></div>
                @endforeach
                @foreach ($order->discounts as $discount)
                    <div class="price-list__saving"><dt>{{ $discount->label }}</dt><dd>-₱{{ number_format($discount->amount, 2) }}</dd></div>
                @endforeach
                <div class="price-list__total"><dt>Total</dt><dd>₱{{ number_format($order->total, 2) }}</dd></div>
            </dl>

            <div class="form-actions">
                <a href="{{ route('shop.index') }}" class="btn btn-secondary">Continue Shopping</a>
                <a href="{{ route('user.order.details', $order->id) }}" class="btn btn-primary">View Order</a>
            </div>
        </section>
    </main>
@endsection
