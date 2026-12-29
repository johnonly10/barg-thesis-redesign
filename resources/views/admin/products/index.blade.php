@extends('layouts.admin')

@section('content')
    @vite('resources/css/pages/admin/products/index.css')

    <x-loading-overlay />

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Products" :crumbs="['Products' => null]">
                <div class="dropdown">
                    <button class="btn btn-outline-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="icon-archive"></i> Archive <i class="icon-chevron-down"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end menu-dropdown">
                        <li><a class="dropdown-item" href="{{ route('admin.archived-products') }}">Archived products</a></li>
                        <li><a class="dropdown-item" href="{{ route('admin.archived-variants') }}">Archived variants</a></li>
                    </ul>
                </div>
                <button class="btn btn-outline-secondary" type="button" data-export><i class="icon-download"></i> Export CSV</button>
                <a class="btn btn-primary" href="{{ route('admin.product.add') }}"><i class="icon-plus"></i> Add product</a>
            </x-admin.page-header>

            <div class="wg-box">
                <x-admin.list-filters search-id="product-search" placeholder="Search name, SKU or description...">
                    <!-- Category Filter -->
                    <div class="col-md-6 col-lg-4">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Category</label>
                            <select name="category" id="category" class="filter-select form-select">
                                <option value="">All Categories</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}"
                                        {{ request('category') == $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                    @if ($category->children->isNotEmpty())
                                        @foreach ($category->children as $child)
                                            <option value="{{ $child->id }}"
                                                {{ request('category') == $child->id ? 'selected' : '' }}>
                                                &nbsp;&nbsp;&nbsp;→ {{ $child->name }}
                                            </option>
                                        @endforeach
                                    @endif
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Stock Status Filter -->
                    <div class="col-md-6 col-lg-4">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Stock Status</label>
                            <select name="stock_status" id="stock_status" class="filter-select form-select">
                                <option value="">All Products</option>
                                <option value="instock"
                                    {{ request('stock_status') == 'instock' ? 'selected' : '' }}>
                                    In Stock
                                </option>
                                <option value="reorder"
                                    {{ request('stock_status') == 'reorder' ? 'selected' : '' }}>
                                    Reorder Level
                                </option>
                                <option value="outofstock"
                                    {{ request('stock_status') == 'outofstock' ? 'selected' : '' }}>
                                    Out of Stock
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <div class="filter-group">
                            <label for="featured">Featured</label>
                            <select name="featured" id="featured" class="filter-select form-select">
                                <option value="">All products</option>
                                <option value="1" @selected(request('featured') === '1')>Featured</option>
                                <option value="0" @selected(request('featured') === '0')>Not featured</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-6 col-lg-4">
                        <div class="filter-group">
                            <label for="price_min">Price from</label>
                            <input type="number" min="0" step="0.01" id="price_min" class="form-control" value="{{ request('price_min') }}">
                        </div>
                    </div>
                    <div class="col-6 col-lg-4">
                        <div class="filter-group">
                            <label for="price_max">Price to</label>
                            <input type="number" min="0" step="0.01" id="price_max" class="form-control" value="{{ request('price_max') }}">
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-4">
                        <div class="filter-group">
                            <label for="sort_by">Sort by</label>
                            <select name="sort_by" id="sort_by" class="filter-select form-select">
                                @foreach ([
                                    'newest' => 'Newest first', 'oldest' => 'Oldest first',
                                    'updated' => 'Last updated', 'updated_old' => 'Not updated for long',
                                    'name_asc' => 'Name (A-Z)', 'name_desc' => 'Name (Z-A)',
                                    'sku' => 'SKU (A-Z)', 'sku_desc' => 'SKU (Z-A)',
                                    'category' => 'Category (A-Z)', 'category_desc' => 'Category (Z-A)',
                                    'price_low' => 'Price: low to high', 'price_high' => 'Price: high to low',
                                    'stock_low' => 'Stock: low to high', 'stock_high' => 'Stock: high to low',
                                ] as $value => $label)
                                    <option value="{{ $value }}" @selected(request('sort_by', 'newest') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </x-admin.list-filters>

                <div class="bulk-bar" id="bulk-bar" role="region" aria-label="Selected products" hidden>
                    <strong aria-live="polite"></strong>
                    <button class="btn btn-sm btn-outline-secondary" type="button" data-bulk="feature">Feature</button>
                    <button class="btn btn-sm btn-outline-secondary" type="button" data-bulk="unfeature">Stop featuring</button>
                    <button class="btn btn-sm btn-outline-secondary" type="button" data-export>Export</button>
                    <button class="btn btn-sm btn-warning" type="button" data-bulk="archive">Archive</button>
                </div>
                <form id="bulk-form" method="POST" action="{{ route('admin.products.bulk') }}" hidden>
                    @csrf
                    <input type="hidden" name="action">
                </form>
                <div class="table-all-user g-table">
                    <div class="table-responsive">
                        <div id="js-products-partial-target">
                            @include('admin.products.partials.table', ['products' => $products])
                        </div>
                    </div>
                </div>

                <div class="divider"></div>

                <div class="flex items-center justify-between flex-wrap gap10 wgp-pagination"
                    id="js-products-partial-target-pagination">
                    @include('admin.products.partials.pagination', ['products' => $products])
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @pageData([
        'adminProductsUrl' => route('admin.products'),
        'exportUrl' => route('admin.products.export'),
        'requestArchived' => request('archived', 0),
    ])
    @vite('resources/js/pages/admin/products/index.js')
@endpush
