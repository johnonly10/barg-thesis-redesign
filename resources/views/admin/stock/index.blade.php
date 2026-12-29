@extends('layouts.admin')

@section('content')
    <x-loading-overlay />

    <x-admin.page-header title="Stock Movements" :crumbs="['Stock Movements' => null]">
        <a class="btn btn-outline-secondary" href="{{ route('admin.report-center.show', 'stock-history') }}"><i class="icon-file-text"></i> Report</a>
        @if (Auth::user()->isAdmin())
            <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#stockModal"><i class="icon-plus"></i> Update stock</button>
        @endif
    </x-admin.page-header>

    <div class="wg-box">
        <x-admin.list-filters search-id="stock-search" placeholder="Search product, SKU, reason or reference...">
            <div class="col-md-6 col-lg-3">
                <div class="filter-group">
                    <label for="type">Type</label>
                    <select id="type" class="filter-select form-select">
                        <option value="">All types</option>
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="filter-group">
                    <label for="product">Product</label>
                    <select id="product" class="filter-select form-select">
                        <option value="">All products</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected(request('product') == $product->id)>{{ $product->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="filter-group">
                    <label for="from">From</label>
                    <input type="date" id="from" class="form-control" value="{{ request('from') }}">
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="filter-group">
                    <label for="to">To</label>
                    <input type="date" id="to" class="form-control" value="{{ request('to') }}">
                </div>
            </div>
        </x-admin.list-filters>

        <div class="table-responsive" id="js-movements-partial-target">
            @include('admin.stock.partials.table')
        </div>
        <div id="js-movements-partial-target-pagination">{{ $movements->links('pagination::bootstrap-5') }}</div>
    </div>

    @if (Auth::user()->isAdmin())
        <x-admin.stock-form :products="$products" />
    @endif
@endsection

@push('scripts')
    @pageData(['stockUrl' => route('admin.stock.index')])
    @vite('resources/js/pages/admin/stock/index.js')
@endpush
