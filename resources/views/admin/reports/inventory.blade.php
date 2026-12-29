@extends('layouts.admin')

@section('content')
    <div class="main-content-wrap">
        {{-- Page Header --}}
        <x-admin.page-header title="Inventory Report" :crumbs="['Inventory Report' => null]" />

        {{-- Validation Errors --}}
        @if ($errors->any())
            <div class="alert alert-danger border-0 rounded-3 shadow-sm mb-4">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li class="text-danger">{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Filter Card --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-0 py-3">
                <div class="d-flex align-items-center">
                    <h6 class="mb-0 fw-semibold text-gray-800">Filter Inventory</h6>
                </div>
            </div>
            <div class="card-body p-4">
                <form method="GET" action="{{ route('admin.report-inventory') }}" id="filterForm" class="filter-form">
                    <div class="row g-3 align-items-end">
                        <div class="col-lg-4 col-md-6">
                            <label for="stock_status" class="form-label text-gray-700 fw-medium mb-2">Status</label>
                            <select name="stock_status" id="stock_status"
                                class="form-select form-control-lg border-gray-300" style="border-radius: 8px;">
                                <option value="">All Items</option>
                                <option value="instock" {{ request('stock_status') == 'instock' ? 'selected' : '' }}>In
                                    Stock</option>
                                <option value="outofstock" {{ request('stock_status') == 'outofstock' ? 'selected' : '' }}>
                                    Out of Stock</option>
                                <option value="reorder" {{ request('stock_status') == 'reorder' ? 'selected' : '' }}>Reorder
                                    Level</option>
                            </select>
                        </div>

                        <div class="col-lg-4 col-md-6 d-flex align-items-end gap-2">
                            <a href="{{ route('admin.report-inventory') }}"
                                class="btn btn-outline-secondary btn-lg px-4 fw-medium" style="border-radius: 8px;">
                                <i class="fas fa-refresh me-2"></i>Reset
                            </a>
                        </div>
                    </div>
                </form>

            </div>
        </div>

        {{-- Inventory Table Card --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 py-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <div>
                            <h6 class="mb-0 fw-semibold text-gray-800">Inventory Report Overview</h6>
                            <small class="text-muted">Product categories and current stock status</small>
                        </div>
                    </div>

                    {{-- Print Form (kept backend logic intact) --}}
                    <form action="{{ route('admin.report-inventory.pdf') }}" method="GET" target="_blank">
                        <input type="hidden" name="stock_status" id="download_stock_status"
                            value="{{ request('stock_status') }}">
                        <button type="submit" class="btn btn-outline-dark fs-5 py-3 px-4 w-auto"
                            style="border-radius: 8px;">
                            <i class="fas fa-file-pdf me-1"></i>PRINT
                        </button>
                    </form>
                </div>
            </div>

            <div class="card-body p-0">
                @if ($products->isEmpty())
                    <div class="text-center py-5">
                        <div class="d-flex flex-column align-items-center">
                            <div class="bg-gray-100 rounded-circle d-flex align-items-center justify-content-center mb-3"
                                style="width: 60px; height: 60px;">
                                <i class="fas fa-box-open text-gray-400" style="font-size: 1.5rem;"></i>
                            </div>
                            <h6 class="text-gray-600 mb-1" style="font-size: 1.5rem;">No Products Found</h6>
                            <p class="text-gray-500 mb-3 small" style="font-size: 1.25rem;">
                                There are no products matching your current filter criteria.
                            </p>
                            <a href="{{ route('admin.report-inventory') }}" class="btn btn-primary"
                                style="border-radius: 8px;">
                                <i class="fas fa-refresh me-2"></i>Reset Filters
                            </a>
                        </div>
                    </div>
                @else
                    <div class="px-4 pt-3 pb-2">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="small text-gray-600 me-2">Stock:</span>

                            <span class="badge badge-instock">In Stock</span>
                            <span class="badge badge-reorder">Reorder Level</span>
                            <span class="badge badge-outofstock">Out of Stock</span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover mb-0" id="dataTable" width="100%" cellspacing="0">
                            <thead class="table-light">
                                <tr>
                                    <th class="border-0 fw-semibold text-gray-700 py-3 px-4 text-center">
                                        Product Name</th>
                                    <th class="border-0 fw-semibold text-gray-700 py-3 px-4 text-center">
                                        Category</th>
                                    {{-- <th class="border-0 fw-semibold text-gray-700 py-3 px-4 text-center">Price</th> --}}
                                    <th class="border-0 fw-semibold text-gray-700 py-3 px-4 text-center">
                                        Stock Status</th>
                                    <th class="border-0 fw-semibold text-gray-700 py-3 px-4 text-center">
                                        Current Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($products as $product)
                                    @php
                                        $currentStock = $product->attributeValues->isNotEmpty()
                                            ? $product->attributeValues->sum('quantity')
                                            : $product->current_stock;
                                    @endphp
                                    <tr class="border-bottom">
                                        <td class="py-4 px-4 text-center" data-label="Product Name">
                                            <span class="product-name">{{ $product->name }}</span>
                                        </td>
                                        <td class="py-4 px-4 text-center" data-label="Category">
                                            <span class="category-name text-muted">
                                                {{ $product->category->name }}
                                            </span>
                                        </td>
                                        {{-- 
                                        <td class="py-4 px-4 text-center" data-label="Price">
                                            <div class="price-info">
                                                @if ($product->attributeValues->isNotEmpty())
                                                    ₱{{ number_format($product->attributeValues->first()->price, 2) }}
                                                @else
                                                    ₱{{ number_format($product->price, 2) }}
                                                @endif
                                            </div>
                                        </td>
                                        --}}
                                        <td class="py-4 px-4 text-center" data-label="Stock Status">
                                            @if ($currentStock <= $product->outofstock_quantity)
                                                <span class="badge badge-outofstock">
                                                    Out of Stock
                                                </span>
                                            @elseif ($currentStock <= $product->reorder_quantity)
                                                <span class="badge badge-reorder">
                                                    Reorder Level
                                                </span>
                                            @else
                                                <span class="badge badge-instock">
                                                    In Stock
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-4 px-4 text-center" data-label="Current Stock">
                                            <span class="stock-quantity">
                                                {{ number_format($currentStock) }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination --}}
                    @if ($products->count() > 0)
                        <div class="card-footer bg-white border-0 py-3">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="text-muted">
                                    Showing {{ $products->firstItem() }} to {{ $products->lastItem() }} of
                                    {{ $products->total() }} entries
                                </div>
                                <div>
                                    {{ $products->appends(request()->input())->links('pagination::bootstrap-5') }}
                                </div>
                            </div>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/admin/reports/inventory.css')
@endpush

@push('scripts')
    @vite('resources/js/pages/admin/reports/inventory.js')
@endpush
