@extends('layouts.guest')

@section('content')
    <x-header title="Shopping Cart" :breadcrumbs="$breadcrumbs" />

    <main class="container page-section">
        @if ($items->isNotEmpty())
            <x-steps :steps="['Cart', 'Pick-up schedule', 'Confirmed']" :current="1" label="Checkout progress" />
        @endif
        <x-flash />

        @if ($items->count() > 0)
            <div class="cart">
                <div class="wg-box">
                    <div class="table-responsive">
                        <table class="table cart-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Variations</th>
                                    <th>Unit Price</th>
                                    <th>Quantity</th>
                                    <th>Total</th>
                                    <th><span class="visually-hidden">Remove</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($items as $item)
                                    @php
                                        $variants = $products->get($item->id)?->attributeValues
                                            ->filter(fn ($value) => $value->productAttribute)
                                            ->groupBy('product_attribute_id') ?? collect();
                                        $chosen = $item->options['variant_attributes'] ?? [];
                                        $maxQuantity = !empty($item->options['is_variant'])
                                            ? $item->options['variant_quantity']
                                            : $item->model->quantity;
                                    @endphp
                                    <tr id="cart-item-{{ $item->rowId }}">
                                        <td>
                                            <div class="table-product">
                                                <img loading="lazy" width="64" height="64" alt=""
                                                    src="{{ asset('uploads/products/thumbnails') }}/{{ $item->model->image }}">
                                                <div>
                                                    <strong class="js-item-name">{{ $item->name }}</strong>
                                                    <small>{{ collect($chosen)->map(fn ($value, $name) => "$name: $value")->join(', ') ?: 'No variant' }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <form action="{{ route('cart.item.updateVariant', ['rowId' => $item->rowId]) }}"
                                                method="POST" class="variant-form">
                                                @csrf
                                                @method('PUT')
                                                @foreach ($variants as $attributeId => $values)
                                                    @php($attribute = $values->first()->productAttribute)
                                                    <label>
                                                        <span>{{ $attribute->name }}</span>
                                                        <select name="attribute[{{ $attributeId }}]" class="form-select variant-select">
                                                            @foreach ($values as $variant)
                                                                <option value="{{ $variant->id }}" @selected(($chosen[$attribute->name] ?? null) == $variant->value)>
                                                                    {{ $variant->value }}</option>
                                                            @endforeach
                                                        </select>
                                                    </label>
                                                @endforeach
                                                <div class="variant-actions" hidden>
                                                    <button type="reset" class="btn btn-secondary btn-sm">Cancel</button>
                                                    <button type="submit" class="btn btn-primary btn-sm">Confirm</button>
                                                </div>
                                            </form>
                                        </td>
                                        <td>₱{{ number_format($item->price, 2) }}</td>
                                        <td>
                                            <div class="qty-control">
                                                <button type="button" data-cart-action="decrease" data-row-id="{{ $item->rowId }}"
                                                    aria-label="Decrease quantity">-</button>
                                                <input type="number" name="quantity" value="{{ $item->qty }}" min="1"
                                                    max="{{ $maxQuantity }}" class="qty-control__number" aria-label="Quantity" readonly>
                                                <button type="button" data-cart-action="increase" data-row-id="{{ $item->rowId }}"
                                                    aria-label="Increase quantity">+</button>
                                            </div>
                                        </td>
                                        <td><strong class="item-total">₱{{ number_format($item->price * $item->qty, 2) }}</strong></td>
                                        <td>
                                            <form action="{{ route('cart.item.remove', ['rowId' => $item->rowId]) }}" method="POST"
                                                class="remove-item-form" data-item-name="{{ $item->name }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="icon-button" aria-label="Remove {{ $item->name }}">
                                                    <i class="fa-regular fa-trash" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="cart__actions">
                        <a href="{{ route('shop.index') }}" class="btn btn-secondary">Continue Shopping</a>
                        <form action="{{ route('cart.empty') }}" method="POST" id="clear-cart-form">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-outline-danger" type="submit">Clear Cart</button>
                        </form>
                    </div>
                </div>

                <aside class="wg-box action-panel">
                    <h2>Cart Total</h2>
                    <div id="cartTotals" aria-live="polite">@include('user.cart.partials.totals')</div>

                    @if ($summary['coupon'] && !$summary['couponError'])
                        <form action="{{ route('cart.coupon.remove') }}" method="POST" class="coupon">
                            @csrf
                            @method('DELETE')
                            <span>Code <strong>{{ $summary['coupon'] }}</strong> is applied</span>
                            <button type="submit" class="btn btn-secondary btn-sm">Remove</button>
                        </form>
                    @else
                        <form action="{{ route('cart.coupon.apply') }}" method="POST" class="coupon">
                            @csrf
                            <label class="form-label" for="couponCode">Promo code</label>
                            <input type="text" class="form-control" id="couponCode" name="code" value="{{ old('code') }}" maxlength="40" autocomplete="off" autocapitalize="characters" required>
                            <button type="submit" class="btn btn-outline-primary">Apply</button>
                            @error('code')<p class="error-message" role="alert">{{ $message }}</p>@enderror
                        </form>
                        @foreach ($offers as $offer)
                            <p class="coupon__offer"><strong>{{ $offer->code }}</strong> {{ $offer->valueLabel() }}
                                @if ($offer->min_spend) from ₱{{ number_format($offer->min_spend, 2) }} @endif</p>
                        @endforeach
                    @endif

                    <a href="{{ route('cart.checkout') }}" class="btn btn-primary btn-lg w-100">Process Checkout</a>
                    <ul class="assurance">
                        <li><i class="fa-regular fa-money-bill" aria-hidden="true"></i> You pay at the cashier when you pick up</li>
                    </ul>
                </aside>
            </div>
        @else
            <x-empty-state class="wg-box" icon="fas fa-shopping-bag" title="Your cart is empty" text="Goods you add from the shop are kept here until you check out.">
                <a href="{{ route('shop.index') }}" class="btn btn-primary">Shop Now</a>
            </x-empty-state>
        @endif
    </main>
@endsection

@push('scripts')
    @vite('resources/js/pages/user/cart/index.js')
@endpush
