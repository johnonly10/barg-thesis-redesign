@extends('layouts.customer', ['title' => 'My Wishlist', 'text' => 'Products you saved. Prices and stock are always the current ones.'])

@section('account')
    @if ($products->isEmpty())
        <x-empty-state class="wg-box" icon="fa-regular fa-heart" title="Your wishlist is empty"
            text="Tap the heart on a product to find it here again.">
            <a href="{{ route('shop.index') }}" class="btn btn-primary">Browse Products</a>
        </x-empty-state>
    @else
        <div class="item-grid">
            @foreach ($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
        <div class="shop__pages">{{ $products->links('pagination::bootstrap-5') }}</div>
    @endif

    @if ($suggestions->isNotEmpty())
        <section class="product__related">
            <h2 class="section-title">Picked for You</h2>
            <div class="item-row" tabindex="0" role="group" aria-label="Picked for you">
                @foreach ($suggestions as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif
@endsection
