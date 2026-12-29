{{-- The script of the shop reads the total for the result count. --}}
<div data-total="{{ $products->total() }}">
    @if ($products->isEmpty())
        <x-empty-state class="wg-box" icon="fa-regular fa-magnifying-glass" title="No products found"
            text="Try another word or remove a filter.">
            <a href="{{ route('shop.index') }}" class="btn btn-primary">Show All Products</a>
        </x-empty-state>
    @else
        <div class="item-grid">
            @foreach ($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    @endif
</div>
