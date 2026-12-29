{{-- One order in the customer's lists. $placed adds the line with its age and expiry. --}}
@php($placed ??= null)

<article class="wg-box record-card">
    <div class="record-card__head">
        <div>
            <h2>Order #{{ $order->id }}</h2>
            <p>Reservation:
                {{ $order->reservation_date ? \Carbon\Carbon::parse($order->reservation_date)->format('F d, Y') : 'Not scheduled' }}
            </p>
        </div>
        <x-status-badge :status="$order->status" />
    </div>

    <dl class="detail-list">
        <div><dt>Customer</dt><dd>{{ $order->user->name }}</dd></div>
        <div><dt>Phone</dt><dd>{{ $order->user->phone_number }}</dd></div>
        <div><dt>Items</dt><dd>{{ $order->orderItems->count() }}</dd></div>
        <div><dt>Total</dt><dd class="amount">₱{{ number_format($order->total, 2) }}</dd></div>
    </dl>

    <details class="item-list">
        <summary>View Items ({{ $order->orderItems->count() }})</summary>
        @foreach ($order->orderItems as $item)
            <div class="item-list__row">
                <img src="{{ asset('uploads/products/thumbnails/' . $item->product->image) }}" alt="" width="52" height="52" loading="lazy">
                <div class="item-list__info">
                    <strong>{{ $item->product->name }}</strong>
                    <span>Qty: {{ $item->quantity }}</span>
                    @foreach (json_decode($item->options ?? '', true)['variant_attributes'] ?? [] as $attribute => $value)
                        <span>{{ $attribute }}: {{ $value }}</span>
                    @endforeach
                </div>
                <div class="item-list__price">
                    <strong>₱{{ number_format($item->price * $item->quantity, 2) }}</strong>
                    <span>₱{{ number_format($item->price, 2) }} each</span>
                </div>
            </div>
        @endforeach
    </details>

    <div class="record-card__foot">
        <span>{{ $placed }}</span>
        <a href="{{ route('user.order.details', $order->id) }}" class="btn btn-outline-primary">
            <i class="fas fa-eye" aria-hidden="true"></i> Details
        </a>
    </div>
</article>
