@extends('layouts.customer', [
    'title' => last($breadcrumbs)['label'],
    'text' => 'Track your active reservations',
])

@section('account')
    @forelse ($orders as $order)
        @include('user.orders.partials.order-card')
    @empty
        <x-empty-state class="wg-box" icon="fas fa-shopping-bag" title="No Orders Yet" text="You haven’t placed any reservations yet.">
            <a href="{{ route('shop.index') }}" class="btn btn-primary">Browse Products</a>
        </x-empty-state>
    @endforelse

    {{ $orders->links('pagination::bootstrap-5') }}
@endsection
