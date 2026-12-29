{{-- Content of the cart panel; behaviour in js/modules/cart.js. --}}
@if ($items->isEmpty())
    <x-empty-state icon="fa-regular fa-bag-shopping" title="Your cart is empty" text="Products you add will be listed here.">
        <a href="{{ route('shop.index') }}" class="btn btn-primary">Shop Now</a>
    </x-empty-state>
@else
    <ul class="drawer__items">
        @foreach ($items as $item)
            <li>
                <img src="{{ asset('uploads/products/thumbnails/' . $item->model->image) }}" alt="" width="64" height="64">
                <div>
                    <strong>{{ $item->name }}</strong>
                    <span>₱{{ number_format($item->price, 2) }}</span>
                    <div class="qty-control">
                        <button type="button" data-drawer-step="decrease" data-row-id="{{ $item->rowId }}"
                            aria-label="{{ $item->qty > 1 ? 'Decrease quantity of' : 'Remove' }} {{ $item->name }}">
                            @if ($item->qty > 1) - @else <i class="fa-regular fa-trash" aria-hidden="true"></i> @endif
                        </button>
                        <output>{{ $item->qty }}</output>
                        <button type="button" data-drawer-step="increase" data-row-id="{{ $item->rowId }}"
                            aria-label="Increase quantity of {{ $item->name }}">+</button>
                    </div>
                </div>
                <strong class="amount">₱{{ number_format($item->price * $item->qty, 2) }}</strong>
            </li>
        @endforeach
    </ul>
    <div class="drawer__foot">
        @include('user.cart.partials.totals')
        <a href="{{ route('cart.checkout') }}" class="btn btn-primary btn-lg">Checkout</a>
        <a href="{{ route('cart.index') }}" class="btn btn-secondary">View Cart</a>
    </div>
@endif
