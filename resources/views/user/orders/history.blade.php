@extends('layouts.customer', [
    'title' => last($breadcrumbs)['label'],
    'text' => 'Track your past reservations',
])

@section('account')
    @forelse ($orders as $order)
        @php
            // Orders leave the history 30 days after they were placed.
            $expiresOn = $order->created_at->copy()->addDays(30);
            $days = (int) now()->diffInDays($expiresOn, false);
            $weeks = (int) ceil($days / 7);
            [$tone, $notice] = match (true) {
                $days < 0, $days > 21 => [null, null],
                $days === 0 => ['danger', 'will be removed from your history in less than 24 hours'],
                $days <= 3 => ['danger', "will be removed from your history in $days " . Str::plural('day', $days)],
                $days <= 7 => ['warning', 'will be removed from your history in ' . ($days === 7 ? '1 week' : "$days days")],
                $days <= 14 => ['info', "will be automatically archived in $weeks weeks"],
                default => ['light', "will be archived in approximately $weeks weeks"],
            };
        @endphp

        @if ($notice)
            <div class="alert alert-{{ $tone }} alert-dismissible fade show" role="alert">
                <i class="fas fa-clock mt-1" aria-hidden="true"></i>
                <div><strong>Notice:</strong> Order #{{ $order->id }} {{ $notice }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @include('user.orders.partials.order-card', [
            'placed' => 'Order placed ' . $order->created_at->diffForHumans() . ' · ' .
                ($days > 0 ? 'Expires ' . $expiresOn->format('M d, Y') : 'Expired'),
        ])
    @empty
        <x-empty-state class="wg-box" icon="fas fa-shopping-bag" title="No Orders Yet" text="You haven’t placed any reservations yet.">
            <a href="{{ route('shop.index') }}" class="btn btn-primary">Browse Products</a>
        </x-empty-state>
    @endforelse

    {{ $orders->links('pagination::bootstrap-5') }}
@endsection
