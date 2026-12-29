@extends('layouts.guest')

@section('description', 'Uniforms, souvenirs, stationery and campus supplies of Cavite State University.')

@php
    $selected = array_filter(explode(',', $f_categories));
    $prices = ['' => 'All Prices', '0-50' => '₱0 - ₱50', '50-100' => '₱50 - ₱100', '100-200' => '₱100 - ₱200',
        '200-500' => '₱200 - ₱500', '500+' => '₱500+'];
    $orders = [-1 => 'Default', 5 => 'Best Sellers', 1 => 'Newest First', 2 => 'Oldest First',
        6 => 'Top Rated', 3 => 'Price: Low to High', 4 => 'Price: High to Low'];
@endphp

@section('content')
    <x-header :title="last($breadcrumbs)['label']" :breadcrumbs="$breadcrumbs"
        text="Official uniforms, souvenirs and campus supplies from the BaRG Unit." />

    <main class="container page-section" id="shop">
        <x-flash />

        {{-- Fields outside the form belong to it through their "form" attribute. --}}
        <div class="shop__search">
            <i class="fa-regular fa-magnifying-glass" aria-hidden="true"></i>
            <input type="search" class="form-control" name="search" form="shopFilters" value="{{ $search }}"
                placeholder="Search products" aria-label="Search products" autocomplete="off">
        </div>

        <nav class="shop__chips" aria-label="Product categories">
            <a href="{{ route('shop.index') }}" class="chip" data-chip="">All Products</a>
            @foreach ($categories as $category)
                <a href="{{ route('shop.index', ['categories' => $category->children->pluck('id')->prepend($category->id)->join(',')]) }}"
                    class="chip" data-chip="{{ $category->id }}">{{ $category->name }}</a>
            @endforeach
        </nav>

        <div class="shop">
            <form action="{{ route('shop.index') }}" method="GET" id="shopFilters" class="offcanvas-lg offcanvas-start shop__filters"
                tabindex="-1" aria-labelledby="shopFiltersTitle">
                <input type="hidden" name="page" value="{{ $products->currentPage() }}">
                <input type="hidden" name="sex" value="{{ request('sex') }}">

                <div class="offcanvas-header">
                    <h2 id="shopFiltersTitle">Filters</h2>
                    <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#shopFilters"
                        aria-label="Close"></button>
                </div>

                <div class="offcanvas-body">
                    <h3>Categories</h3>
                    @foreach ($categories as $category)
                        @php($open = in_array($category->id, $selected) || $category->children->pluck('id')->intersect($selected)->isNotEmpty())
                        <fieldset data-category-group="{{ $category->id }}">
                            <legend class="visually-hidden">{{ $category->name }}</legend>
                            <div class="shop__group">
                                <label class="shop__category">
                                    <input type="checkbox" value="{{ $category->id }}" data-category="parent" @checked(in_array($category->id, $selected))>
                                    <span>{{ $category->name }}</span>
                                    <small>{{ $category->total_products }}</small>
                                </label>
                                @if ($category->children->isNotEmpty())
                                    <button type="button" class="shop__toggle" data-bs-toggle="collapse" data-bs-target="#shopGroup{{ $category->id }}"
                                        aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="shopGroup{{ $category->id }}"
                                        aria-label="Show the categories of {{ $category->name }}">
                                        <i class="fa-regular fa-chevron-down" aria-hidden="true"></i>
                                    </button>
                                @endif
                            </div>
                            <div @class(['collapse', 'show' => $open]) id="shopGroup{{ $category->id }}">
                                @foreach ($category->children as $child)
                                    <label class="shop__category shop__category--child">
                                        <input type="checkbox" value="{{ $child->id }}" data-category="child" @checked(in_array($child->id, $selected))>
                                        <span>{{ $child->name }}</span>
                                        <small>{{ $child->products_count }}</small>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach

                    <fieldset class="shop__prices">
                        <legend>Show</legend>
                        <label class="shop__category">
                            <input type="checkbox" name="only[]" value="stock" data-only @checked(in_array('stock', $only))>
                            <span>In stock</span>
                        </label>
                        @if ($hasSale)
                            <label class="shop__category">
                                <input type="checkbox" name="only[]" value="sale" data-only @checked(in_array('sale', $only))>
                                <span>On sale</span>
                            </label>
                        @endif
                    </fieldset>

                    <fieldset class="shop__prices">
                        <legend>Price</legend>
                        @foreach ($prices as $value => $label)
                            <label class="shop__category">
                                <input type="radio" name="priceRange" value="{{ $value }}" @checked((string) $value === (string) $priceRange)>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                </div>

                <div class="shop__apply d-lg-none">
                    <button type="button" class="btn btn-primary btn-lg w-100" data-bs-dismiss="offcanvas" data-bs-target="#shopFilters">
                        Show Products
                    </button>
                </div>
            </form>

            <div class="shop__list">
                <div class="shop__toolbar">
                    <p class="shop__count" id="shopCount" role="status">{{ $products->total() }} {{ Str::plural('product', $products->total()) }}</p>
                    <button type="button" class="btn btn-secondary d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#shopFilters"
                        aria-controls="shopFilters">
                        <i class="fa-regular fa-sliders" aria-hidden="true"></i> Filters
                        <span class="list-toolbar__count" id="shopFilterCount" hidden></span>
                    </button>
                    <label class="shop__sort">
                        <span>Sort by</span>
                        <select class="form-select" name="order" form="shopFilters">
                            @foreach ($orders as $value => $label)
                                <option value="{{ $value }}" @selected($order == $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                <div class="active-filters shop__active" id="shopActive" hidden></div>

                <div id="product-list">
                    @include('shared.shop.partials.product-list', ['products' => $products])
                </div>
                <div id="pagination-container" class="shop__pages">
                    @include('admin.products.partials.pagination', ['products' => $products])
                </div>
            </div>
        </div>

        @if ($recent->isNotEmpty())
            <section class="product__related">
                <h2 class="section-title">Recently Viewed</h2>
                <div class="item-row" tabindex="0" role="group" aria-label="Recently viewed">
                    @foreach ($recent as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </section>
        @endif
    </main>
@endsection

@push('styles')
    @vite('resources/css/pages/shared/shop/index.css')
@endpush

@push('scripts')
    @vite('resources/js/pages/shared/shop/index.js')
@endpush
