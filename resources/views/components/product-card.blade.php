{{--
    Product in a list. A product without stock cannot be opened. Load products with Product::forCards().
    Every badge comes from the stock, the sales and the date of the product.
--}}
@props(['product'])
@inject('catalog', 'App\Services\Shared\CatalogService')

@php
    $stock = $product->availableStock();
    $url = $stock > 0 ? route('shop.product.details', ['product_slug' => $product->slug]) : null;
    $hasVariants = $product->attributeValues->isNotEmpty();
    $canAdd = !$hasVariants && $stock > (int) $product->outofstock_quantity;
    $sold = (int) $product->sold_count;
    $badges = array_slice(array_filter([
        !$url ? ['Out of Stock', 'dark'] : null,
        $url && $stock <= 5 ? ['Almost Sold Out', 'danger'] : null,
        $url && $stock > 5 && $stock <= 15 ? ['Limited Stock', 'warning'] : null,
        $catalog->isBestSeller($product) ? ['Best Seller', 'accent'] : null,
        $product->created_at->diffInDays(now()) <= 7 ? ['New', 'success'] : null,
    ]), 0, 2);
@endphp

<article @class(['item-card', 'is-unavailable' => !$url])>
    <div class="item-card__media">
        <img class="item-card__image" src="{{ $product->photoUrl() }}" alt="" width="400" height="400"
            loading="lazy" decoding="async">
        <div class="item-card__badges">
            @foreach ($badges as [$label, $tone])
                <span class="badge bg-{{ $tone }}">{{ $label }}</span>
            @endforeach
        </div>
        @if ($url)
            <button type="button" class="item-card__quick" data-quick-view="{{ route('shop.product.quick-view', $product->slug) }}"
                aria-label="Quick view of {{ $product->name }}">
                <i class="fa-regular fa-eye" aria-hidden="true"></i> Quick View
            </button>
        @endif
    </div>
    <x-wishlist-button :product="$product" class="item-card__save" />

    <div class="item-card__body">
        @if ($product->category)
            <p class="item-card__category">{{ $product->category->name }}</p>
        @endif
        <h3 class="item-card__title">
            @if ($url)
                <a href="{{ $url }}">{{ $product->name }}</a>
            @else
                {{ $product->name }}
            @endif
        </h3>
        @if ($product->rating || $sold > 0)
            <p class="item-card__proof">
                <x-rating :value="$product->rating" :count="$product->reviews_count" />
                @if ($sold > 0)
                    <span>{{ number_format($sold) }} sold</span>
                @endif
            </p>
        @endif
        <p class="item-card__text">{{ $product->short_description ?: 'No description available' }}</p>
        <div class="item-card__foot">
            <x-price :product="$product" class="item-card__price" />
            <span @class(['item-card__stock', 'is-in' => $stock > 5, 'is-low' => $stock > 0 && $stock <= 5, 'is-out' => $stock <= 0])>
                {{ $stock > 5 ? $stock . ' available' : ($stock > 0 ? "Only {$stock} left" : 'Out of stock') }}
            </span>
        </div>

        @if ($canAdd)
            <button type="button" class="btn btn-primary item-card__action" data-add-to-cart="{{ $product->id }}"
                data-name="{{ $product->name }}" data-url="{{ route('cart.add') }}" data-login-url="{{ route('login') }}"
                aria-label="Add {{ $product->name }} to cart">
                <i class="fa-regular fa-cart-plus" aria-hidden="true"></i> Add to Cart
            </button>
        @elseif ($url && $hasVariants)
            <button type="button" class="btn btn-outline-primary item-card__action" data-quick-view="{{ route('shop.product.quick-view', $product->slug) }}"
                aria-label="Choose options of {{ $product->name }}">Choose Options</button>
        @else
            <button type="button" class="btn btn-secondary item-card__action" disabled>Unavailable</button>
        @endif
    </div>
</article>
