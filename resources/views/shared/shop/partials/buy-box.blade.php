{{-- Price, options and order buttons of a product, on its page and in the quick view. Behaviour in js/modules/product-form.js. --}}
@inject('promotions', 'App\Services\Shared\PromotionService')

@php
    $variants = $product->attributeValues->filter->productAttribute;
    $first = $variants->first();
    $quantity = (int) ($first->quantity ?? $product->quantity);
    $limits = ['reorder' => (int) $product->reorder_quantity, 'outOfStock' => (int) $product->outofstock_quantity];
    $regular = (float) ($first->price ?? $product->price);
    $price = $promotions->salePrice($product, $regular);
    $sale = $promotions->saleFor($product, $regular);
@endphp

<div class="buy-box" data-product-form data-limits="{{ json_encode($limits) }}" data-quantity="{{ $quantity }}"
    data-login-url="{{ route('login') }}" data-checkout-url="{{ route('cart.checkout') }}">
    <div class="buy-box__price">
        <strong data-price>₱{{ number_format($price, 2) }}</strong>
        <span class="price__before" data-before @if ($price >= $regular) hidden @endif>
            <span class="visually-hidden">Regular price</span> <s data-regular>₱{{ number_format($regular, 2) }}</s></span>
        <span class="price__saving" data-saving @if ($price >= $regular) hidden @endif>
            Save ₱<span data-saving-amount>{{ number_format($regular - $price, 2) }}</span>
            (<span data-saving-percent>{{ $regular > 0 ? round(($regular - $price) / $regular * 100) : 0 }}</span>%)</span>
    </div>
    @if ($sale)
        <p class="buy-box__sale"><i class="fa-solid fa-tag" aria-hidden="true"></i> {{ $sale->name }}
            @if ($sale->ends_at) <x-countdown :until="$sale->ends_at" /> @endif</p>
    @endif

    <form action="{{ route('cart.add') }}" method="POST">
        @csrf
        <input type="hidden" name="id" value="{{ $product->id }}">
        <input type="hidden" name="variant_id" value="">

        @foreach ($variants->groupBy('product_attribute_id') as $values)
            <fieldset class="product__variants">
                <legend>{{ $values->first()->productAttribute->name }}</legend>
                @foreach ($values as $variant)
                    <button type="button" class="btn btn-outline-primary variant-button" aria-pressed="false" @disabled($variant->quantity <= 0)
                        data-variant="{{ json_encode([
                            'id' => $variant->id,
                            'regular' => (float) $variant->price,
                            'price' => $promotions->salePrice($product, (float) $variant->price),
                            'quantity' => (int) $variant->quantity,
                            'description' => trim($variant->description ?? ''),
                        ]) }}">{{ $variant->value }}</button>
                @endforeach
            </fieldset>
        @endforeach

        <p class="error-message" data-variant-error role="alert" hidden>
            <i class="fas fa-exclamation-triangle" aria-hidden="true"></i> Please select a variant.
        </p>
        <p class="buy-box__note" data-variant-description hidden></p>

        <div class="product__quantity">
            <div class="qty-control">
                <button type="button" data-step="-1" aria-label="Decrease quantity">-</button>
                <input type="number" name="quantity" value="1" min="1" max="{{ max(1, $quantity) }}" aria-label="Quantity">
                <button type="button" data-step="1" aria-label="Increase quantity">+</button>
            </div>
            <span class="buy-box__stock" data-stock aria-live="polite"></span>
        </div>

        <div class="buy-box__actions">
            <button type="submit" class="btn btn-primary btn-lg" data-add><i class="fa-regular fa-cart-plus" aria-hidden="true"></i> Add to Cart</button>
            <button type="submit" class="btn btn-accent btn-lg" data-buy-now>Buy Now</button>
        </div>
    </form>

    <ul class="assurance">
        <li><i class="fa-regular fa-store" aria-hidden="true"></i> Pick up on campus, Monday to Thursday</li>
        <li><i class="fa-regular fa-money-bill" aria-hidden="true"></i> Pay at the cashier when you pick up</li>
        <li><i class="fa-regular fa-badge-check" aria-hidden="true"></i> Official BaRG Unit product</li>
    </ul>
</div>
