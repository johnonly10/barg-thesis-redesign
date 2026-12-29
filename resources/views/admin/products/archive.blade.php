@extends('layouts.admin')

@section('content')
    @vite('resources/css/pages/admin/products/archive.css')

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Archived Products" :crumbs="['Products' => route('admin.products'), 'Archived Products' => null]" />

            <!-- Search & Actions -->
            <div class="actions-wrapper">
                <form class="search-form" method="GET" action="{{ route('admin.archived-products') }}">
                    <input type="text" 
                           placeholder="Search archived products..." 
                           name="search"
                           value="{{ request('search') }}"
                           aria-label="Search products">
                    <button type="submit"><i class="icon-search"></i></button>
                </form>
                <a class="tf-button style-1 w208" href="{{ route('admin.products') }}"> <i class="icon-shopping-bag"></i> All Products</a>
            </div>

            <!-- Bulk Actions -->
            <div class="bulk-actions">
                <label>
                    <input type="checkbox" id="select-all" class="form-checkbox">
                    <span>Select All</span>
                </label>
                <span id="selected-count" class="text-sm text-gray-600">0 selected</span>
                <button class="btn btn-success" id="restore-btn" disabled>
                    <i class="icon-rotate-ccw"></i>
                    <span>Restore</span>
                </button>
            </div>

            <!-- Products Table -->
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th></th>
                            <th>#</th>
                            <th>Product</th>
                            <th>Archived On</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($archivedProducts as $product)
                            <tr>
                                <td>
                                    <input type="checkbox" 
                                           class="select-item form-checkbox" 
                                           data-id="{{ $product->id }}">
                                </td>
                                <td>{{ $product->id }}</td>
                                <td>
                                    <div class="product-info">
                                        <img src="{{ asset('uploads/products/thumbnails/' . $product->image) }}"
                                             alt="{{ $product->name }}"
                                             class="product-image">
                                        <div class="product-details">
                                            <span class="product-name">{{ $product->name }}</span>
                                            @php
                                            $quantity = $product->quantity;
                                            if ($product->attributeValues->count() > 0) {
                                                $firstVariant = $product->attributeValues->first();
                                                $quantity = $firstVariant->quantity ?? $product->quantity;
                                            }
                                            $stockStatus = $quantity > 0 ? 'In Stock' : 'Out of Stock';
                                        @endphp
                                        <span class="badge {{ $stockStatus === 'In Stock' ? 'badge-success' : 'badge-danger' }}">
                                            {{ $stockStatus }}
                                        </span>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $product->archived_at->format('F d, Y') }}</td>
                            </tr>
                        @endforeach
                        @if ($archivedProducts->isEmpty())
                            <tr>
                                <td colspan="4" class="text-center py-8 text-gray-500">
                                    No archived products found.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="pagination-wrapper">
                {{ $archivedProducts->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @pageData([
        'csrfToken' => csrf_token(),
    ])
    @vite('resources/js/pages/admin/products/archive.js')
@endpush