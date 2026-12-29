@php
    $sort = request('sort_by', 'newest');
    $sorts = ['name' => ['name_asc', 'name_desc'], 'sku' => ['sku', 'sku_desc'], 'category' => ['category', 'category_desc'], 'price' => ['price_low', 'price_high'], 'stock' => ['stock_low', 'stock_high'], 'created' => ['newest', 'oldest'], 'updated' => ['updated', 'updated_old']];
    $columns = ['name' => 'Product', 'sku' => 'SKU', 'category' => 'Category', 'price' => 'Price', 'stock' => 'Stock', 'status' => 'Status', 'created' => 'Created', 'updated' => 'Updated'];
@endphp

<table class="table">
    <thead>
        <tr>
            <th class="check-cell"><input type="checkbox" class="row-check" data-check-all aria-label="Select all products on this page"></th>
            @foreach ($columns as $key => $label)
                <th scope="col" @class(['num' => in_array($key, ['price', 'stock'])])>
                    @isset($sorts[$key])
                        <button type="button" class="sort-link {{ in_array($sort, $sorts[$key]) ? 'is-sorted' : '' }}" data-sort="{{ $sorts[$key][$sort === $sorts[$key][0] ? 1 : 0] }}">{{ $label }}<i class="{{ $sort === $sorts[$key][1] ? 'icon-chevron-down' : 'icon-chevron-up' }}" aria-hidden="true"></i></button>
                    @else
                        {{ $label }}
                    @endisset
                </th>
            @endforeach
            <th class="text-center" scope="col">Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($products as $product)
            @php
                $level = app(App\Services\Shared\StockService::class)->levelOf($product);
                [$tone, $status] = ['outofstock' => ['danger', 'Out of stock'], 'reorder' => ['warning', 'Low stock'], 'instock' => ['success', 'In stock']][$level];
                $emptyVariants = $product->attributeValues->where('quantity', 0)->count();
            @endphp
            <tr data-href="{{ route('admin.products.show', $product->id) }}">
                <td class="check-cell"><input type="checkbox" class="row-check" value="{{ $product->id }}" data-check aria-label="Select {{ $product->name }}"></td>
                <td>
                    <div class="cell-product">
                        <img src="{{ asset('uploads/products/thumbnails/' . $product->image) }}" alt="" loading="lazy" width="44" height="44">
                        <div>
                            <a class="name" href="{{ route('admin.products.show', $product->id) }}">{{ $product->name }}</a>
                            <small>{{ $product->attributeValues->isNotEmpty() ? $product->attributeValues->count() . ' ' . Str::plural('variant', $product->attributeValues->count()) : 'No variants' }}{{ $product->featured ? ', featured' : '' }}</small>
                        </div>
                    </div>
                </td>
                <td>{{ $product->sku ?: '—' }}</td>
                <td>{{ $product->category->name ?? 'No category' }}</td>
                <td class="num">{{ $product->priceLabel() }}</td>
                <td class="num">{{ number_format($product->availableStock()) }}</td>
                <td><span class="badge bg-{{ $tone }}" @if ($emptyVariants) title="{{ $emptyVariants }} {{ Str::plural('variant', $emptyVariants) }} without stock" @endif>{{ $status }}</span></td>
                <td class="text-nowrap">{{ $product->created_at?->format('M j, Y') }}</td>
                <td class="text-nowrap">{{ $product->updated_at?->format('M j, Y') }}</td>
                <td>
                    <div class="list-icon-function">
                        <a class="item" href="{{ route('admin.products.show', $product->id) }}" title="Details" aria-label="Details of {{ $product->name }}"><i class="icon-eye"></i></a>
                        <a class="item edit" href="{{ route('admin.product.edit', ['id' => $product->id]) }}" title="Edit" aria-label="Edit {{ $product->name }}"><i class="icon-edit-3"></i></a>
                        <form action="{{ route('admin.product.archive', ['id' => $product->id]) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="item archive" title="Archive" aria-label="Archive {{ $product->name }}"><i class="icon-archive"></i></button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="10"><x-empty-state title="No products found" icon="icon-package" text="Change the search or the filters, or add a product." /></td>
            </tr>
        @endforelse
    </tbody>
</table>
