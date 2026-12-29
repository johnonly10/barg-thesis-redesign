{{-- Dialog for stock-in, stock-out and counted stock. Without a product the admin chooses one first. See js/modules/stock-form.js. --}}
@props(['product' => null, 'products' => null])

@php
    $choices = collect($product ? [$product] : $products)->mapWithKeys(fn ($item) => [$item->id => [
        'url' => route('admin.stock.store', $item->id),
        'stock' => (int) $item->quantity,
        'variants' => $item->attributeValues->map(fn ($variant) => ['id' => $variant->id, 'name' => $variant->value, 'stock' => (int) $variant->quantity])->values(),
    ]]);
    $bag = $errors->stock;
    $chosen = $product?->id ?? old('product');
@endphp

<div class="modal fade" id="stockModal" tabindex="-1" aria-labelledby="stockModalTitle" aria-hidden="true"
    data-stock-form data-open="{{ $bag->any() || request()->boolean('new') ? 'true' : 'false' }}" data-old-variant="{{ old('variant_id') }}">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ $chosen && isset($choices[$chosen]) ? $choices[$chosen]['url'] : '#' }}">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title" id="stockModalTitle">Update stock{{ $product ? ' of ' . $product->name : '' }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @if ($bag->any())
                    <div class="alert alert-danger" role="alert">{{ $bag->first() }}</div>
                @endif

                <div class="stock-types" role="radiogroup" aria-label="What happens to the stock">
                    @foreach (['stock_in' => ['Stock in', 'New stock arrived'], 'stock_out' => ['Stock out', 'Damaged, lost or used'], 'adjustment' => ['Count', 'Set the counted number']] as $value => [$label, $hint])
                        <label class="stock-types__option">
                            <input type="radio" name="type" value="{{ $value }}" @checked(old('type', 'stock_in') === $value)>
                            <span><strong>{{ $label }}</strong><small>{{ $hint }}</small></span>
                        </label>
                    @endforeach
                </div>

                @unless ($product)
                    <div class="field-group">
                        <label class="form-label" for="stock-product">Product</label>
                        <select class="form-select" id="stock-product" name="product" required>
                            <option value="">Choose a product</option>
                            @foreach ($products as $item)
                                <option value="{{ $item->id }}" @selected($chosen == $item->id)>{{ $item->name }}{{ $item->sku ? " ({$item->sku})" : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                @endunless

                <div class="field-group" data-stock-variant hidden>
                    <label class="form-label" for="stock-variant">Variant</label>
                    <select class="form-select" id="stock-variant" name="variant_id"></select>
                </div>

                <div class="field-group">
                    <label class="form-label" for="stock-quantity" data-stock-label>Pieces to add</label>
                    <input class="form-control" type="number" id="stock-quantity" name="quantity" min="1" max="1000000" step="1" inputmode="numeric" value="{{ old('quantity') }}" required>
                    <p class="note-text" data-stock-result aria-live="polite"></p>
                </div>
                <div class="field-group">
                    <label class="form-label" for="stock-reason">Reason</label>
                    <input class="form-control" type="text" id="stock-reason" name="reason" maxlength="255" list="stock-reasons" value="{{ old('reason') }}" required>
                    <datalist id="stock-reasons">
                        @foreach (['New delivery', 'Returned by a customer', 'Damaged', 'Lost', 'Used by the office', 'Physical count'] as $reason)
                            <option value="{{ $reason }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="field-group mb-0">
                    <label class="form-label" for="stock-reference">Reference <span class="note-text">(optional, for example a delivery receipt)</span></label>
                    <input class="form-control" type="text" id="stock-reference" name="reference" maxlength="100" value="{{ old('reference') }}">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save stock</button>
            </div>
        </form>
    </div>
    @pageData(['stock' => $choices])
</div>
