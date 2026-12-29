{{-- Loaded into the quick view dialog of layouts.guest. --}}
<div class="quick-view">
    <img src="{{ $product->photoUrl() }}" alt="{{ $product->name }}" width="480" height="480">
    <div>
        <h2 id="quickViewTitle">{{ $product->name }}</h2>
        <x-rating :value="$product->rating" :count="$product->reviews_count" />
        <p>{{ $product->short_description }}</p>
        @include('shared.shop.partials.buy-box')
        <a href="{{ route('shop.product.details', $product->slug) }}">See full details</a>
    </div>
</div>
