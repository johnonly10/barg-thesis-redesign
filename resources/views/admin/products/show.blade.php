@extends('layouts.admin')

@php
    use App\Support\Reports\ReportFormat;

    $isAdmin = Auth::user()->isAdmin();
    $variants = $product->attributeValues;
    $photos = collect([$product->image, ...(is_array($product->images) ? $product->images : explode(',', (string) $product->images))])->map(fn ($name) => trim($name))->filter()->unique()->take(5);
    [$tone, $status] = ['outofstock' => ['danger', 'Out of stock'], 'reorder' => ['warning', 'Low stock'], 'instock' => ['success', 'In stock']][$level];
@endphp

@section('content')
    <x-admin.page-header :title="$product->name" :crumbs="['Products' => route('admin.products'), $product->name => null]">
        @if ($isAdmin)
            <button class="btn btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#stockModal"><i class="icon-package"></i> Update stock</button>
            <a class="btn btn-primary" href="{{ route('admin.product.edit', ['id' => $product->id]) }}"><i class="icon-edit-3"></i> Edit</a>
        @endif
    </x-admin.page-header>

    @if ($product->archived)
        <div class="alert alert-warning">This product is archived. Customers cannot see it.</div>
    @endif

    <div class="stat-grid stat-grid--compact">
        <x-stat-card label="In stock" :value="number_format($stock)" icon="icon-package" :tone="$tone" :note="$status . ', reorder at ' . number_format($product->reorder_quantity)" />
        <x-stat-card label="Held by open orders" :value="number_format($reserved)" icon="icon-clock" tone="neutral" note="Already taken out of the stock" />
        <x-stat-card label="Sold" :value="number_format($sold)" icon="icon-shopping-bag" tone="success" :note="$lastSold ? 'Last on ' . ReportFormat::value($lastSold, 'date') : 'No paid sale yet'" />
        <x-stat-card label="Sales" :value="ReportFormat::value($revenue, 'money')" icon="icon-dollar-sign" tone="success" note="Paid orders, before order discounts" />
        <x-stat-card label="Stock value" :value="ReportFormat::value($value, 'money')" icon="icon-layers" tone="info" note="At the selling price" />
    </div>

    <div class="details-layout">
        <section class="wg-box">
            <div class="photo-strip">
                @foreach ($photos as $photo)
                    <img src="{{ App\Services\Shared\PhotoCopyService::url('uploads/products', $photo) }}" alt="{{ $loop->first ? $product->name : '' }}" loading="lazy">
                @endforeach
            </div>
            <dl class="facts">
                <div><dt>SKU</dt><dd>{{ $product->sku ?: 'Not set' }}</dd></div>
                <div><dt>Category</dt><dd>{{ collect([$product->category?->parent?->name, $product->category?->name])->filter()->join(' / ') ?: 'No category' }}</dd></div>
                <div><dt>Price</dt><dd>{{ $product->priceLabel() }}</dd></div>
                <div><dt>Featured</dt><dd>{{ $product->featured ? 'Yes' : 'No' }}</dd></div>
                <div><dt>For</dt><dd>{{ ['male' => 'Men', 'female' => 'Women'][$product->sex] ?? 'Everyone' }}</dd></div>
                <div><dt>Created</dt><dd>{{ ReportFormat::value($product->created_at, 'datetime') }}</dd></div>
                <div><dt>Updated</dt><dd>{{ ReportFormat::value($product->updated_at, 'datetime') }}</dd></div>
            </dl>
            @if ($product->short_description)
                <p>{{ $product->short_description }}</p>
            @endif
        </section>

        <div>
            @if ($variants->isNotEmpty())
                <section class="wg-box">
                    <div class="panel-heading"><h2>Variants</h2></div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Variant</th>
                                    <th>Type</th>
                                    <th class="num">Price</th>
                                    <th class="num">Stock</th>
                                    <th>Status</th>
                                    @if ($isAdmin)
                                        <th class="text-end">Stock</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($variants as $variant)
                                    @php($variantLevel = $variant->quantity <= 0 ? ['danger', 'Out of stock'] : ($variant->quantity <= $product->reorder_quantity ? ['warning', 'Low stock'] : ['success', 'In stock']))
                                    <tr>
                                        <td><strong>{{ $variant->value }}</strong></td>
                                        <td>{{ $variant->productAttribute->name ?? '—' }}</td>
                                        <td class="num">{{ ReportFormat::value($variant->price, 'money') }}</td>
                                        <td class="num">{{ number_format($variant->quantity) }}</td>
                                        <td><span class="badge bg-{{ $variantLevel[0] }}">{{ $variantLevel[1] }}</span></td>
                                        @if ($isAdmin)
                                            <td class="text-end"><button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#stockModal" data-stock-variant="{{ $variant->id }}">Update</button></td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            <x-admin.chart-panel title="Pieces sold per month" name="trend" hint="Paid orders of the last twelve months"
                :report="route('admin.report-center.show', ['report' => 'product-sales', 'product' => $product->id])" empty="No paid order in the last twelve months." />
        </div>
    </div>

    <section class="wg-box">
        <div class="panel-heading">
            <h2>Stock history</h2>
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.report-center.show', ['report' => 'stock-history', 'product' => $product->id]) }}">Report</a>
        </div>
        <div class="table-responsive">
            @include('admin.stock.partials.table', ['movements' => $movements, 'showProduct' => false])
        </div>
        {{ $movements->links('pagination::bootstrap-5') }}
    </section>

    @if ($isAdmin)
        <x-admin.stock-form :product="$product" />
    @endif
@endsection

@push('scripts')
    @pageData(['charts' => ['trend' => ['type' => 'stacked', 'labels' => $trend['labels'], 'series' => [['name' => 'Pieces', 'data' => $trend['values']]]]]])
    @vite('resources/js/pages/admin/products/show.js')
@endpush
