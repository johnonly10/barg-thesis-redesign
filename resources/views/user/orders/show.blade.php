@extends('layouts.customer', ['title' => last($breadcrumbs)['label']])

@section('account')
    @if ($order->status === 'canceled' && $order->canceled_reason)
        <div class="alert alert-danger" role="alert">
            <i class="fas fa-exclamation-triangle mt-1" aria-hidden="true"></i>
            <div>
                <strong>Order Canceled.</strong> Reason: {{ $order->canceled_reason }}
                @if ($order->canceled_date)
                    <br><small>Canceled on: {{ \Carbon\Carbon::parse($order->canceled_date)->format('M d, Y') }}</small>
                @endif
                @if ($order->updated_by)
                    <br><small>Updated by: {{ $order->updatedBy->name ?? 'System' }}</small>
                @endif
            </div>
        </div>
    @endif

    <div class="wg-box">
        <div class="record-card__head">
            <h2>Order #{{ $order->id }}</h2>
            <x-status-badge :status="$order->status" />
        </div>

        @if ($order->status !== 'canceled')
            <x-steps :steps="['Order placed', 'Pick up and pay', 'Completed']" :current="$order->status === 'pickedup' ? 4 : 2" label="Order status" />
        @endif

        @php
            $date = fn ($value, $empty) => $value ? \Carbon\Carbon::parse($value)->format('M d, Y') : $empty;
            $customer = $order->user;
            $details = [
                'Order Date' => $order->created_at->format('M d, Y H:i'),
                'Reservation Date' => $date($order->reservation_date, 'Not yet reserved'),
                'Time Slot' => $order->time_slot,
                'Picked Up Date' => $date($order->picked_up_date, 'Not yet picked up'),
                'Canceled Date' => $date($order->canceled_date, 'Not canceled'),
                'Name' => $customer?->name,
                'Phone' => $customer?->phone_number,
            ];

            if ($customer?->isStudent()) {
                $details += [
                    'Year Level' => $customer->year_level,
                    'College' => $customer->college?->name,
                    'Course' => $customer->course?->name,
                ];
            }
        @endphp
        <dl class="detail-list">
            @foreach ($details as $label => $value)
                <div><dt>{{ $label }}</dt><dd>{{ $value ?? '—' }}</dd></div>
            @endforeach
        </dl>
    </div>

    @if ($order->status === 'canceled' && $transaction->status === 'unpaid' && is_null($order->updated_by))
        @php
            $hoursPassed = Carbon\Carbon::parse($order->canceled_date)->diffInHours(now());
            $canRebook = $hoursPassed <= 24;
        @endphp
        <div class="wg-box">
            <h2><i class="fas fa-redo-alt" aria-hidden="true"></i> Re-book This Order</h2>
            <p>Your order was automatically canceled because it was not claimed and paid in time.</p>

            @if ($canRebook)
                <p>You have <strong>{{ max(0, (int) floor(24 - $hoursPassed)) }} hour(s)</strong> remaining to re-book this order.</p>
                <form action="{{ route('user.order.rebook', $order->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-primary">Re-book This Order</button>
                </form>
            @else
                <div class="alert alert-danger mb-0">
                    <div><strong>Re-booking No Longer Available.</strong> This order was canceled more than 24 hours ago and can
                        no longer be re-booked.</div>
                </div>
            @endif
        </div>
    @endif

    <div class="wg-box">
        <h2>Reserved Items</h2>
        @if ($orderItems->count() > 0)
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Variations</th>
                            <th>Unit Price</th>
                            <th>Quantity</th>
                            <th>Total</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orderItems as $item)
                            @php($variants = json_decode($item->options ?? '', true)['variant_attributes'] ?? [])
                            <tr>
                                <td>
                                    <span class="table-product">
                                        <img src="{{ asset('uploads/products/thumbnails/' . $item->product->image) }}" alt=""
                                            width="52" height="52" loading="lazy">
                                        {{ $item->product->name }}
                                    </span>
                                </td>
                                <td>{{ collect($variants)->map(fn ($value, $name) => "$name: $value")->join(', ') ?: 'No variations' }}</td>
                                <td>₱ {{ number_format($item->price, 2) }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td>₱ {{ number_format($item->price * $item->quantity, 2) }}</td>
                                <td>
                                    <a href="{{ route('shop.product.details', ['product_slug' => $item->product->slug]) }}"
                                        class="btn btn-outline-primary btn-sm" target="_blank">View</a>
                                    @if ($order->status === 'pickedup')
                                        <a href="{{ route('shop.product.details', ['product_slug' => $item->product->slug]) }}#reviews"
                                            class="btn btn-primary btn-sm">Review</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $orderItems->links('pagination::bootstrap-5') }}
        @else
            <x-empty-state icon="fas fa-box-open" title="No Items Found" text="This order doesn't contain any items." />
        @endif
    </div>

    <div class="wg-box">
        <h2>Transaction</h2>
        <dl class="detail-list">
            @foreach ($order->discounts as $discount)
                <div><dt>{{ $discount->label }}</dt><dd>-₱ {{ number_format($discount->amount, 2) }}</dd></div>
            @endforeach
            <div><dt>Total</dt><dd class="amount">₱ {{ number_format($order->total, 2) }}</dd></div>
            <div>
                <dt>Status</dt>
                <dd>
                    @if ($transaction->status == 'paid')
                        <span class="badge bg-success">Paid</span>
                    @else
                        <span class="badge bg-danger">Unpaid</span>
                    @endif
                </dd>
            </div>
        </dl>
    </div>

    <div class="form-actions">
        <a class="btn btn-secondary" href="{{ route('user.orders') }}">Back to Orders</a>
    </div>
@endsection
