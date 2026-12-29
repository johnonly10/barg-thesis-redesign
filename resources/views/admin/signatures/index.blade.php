@extends('layouts.admin')

@section('content')
    <x-loading-overlay />

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Signatures" :crumbs="['Signatures' => null]" />

            <div class="wg-box">
                <x-admin.list-filters search-id="signature-search" placeholder="Search by name, position, label...">
                    <!-- Category Filter -->
                    <div class="col-md-6 col-lg-3">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Category</label>
                            <select name="category" id="category" class="filter-select form-select">
                                <option value="">All Categories</option>
                                <option value="facility"
                                    {{ request('category') == 'facility' ? 'selected' : '' }}>
                                    Facility
                                </option>
                                <option value="product"
                                    {{ request('category') == 'product' ? 'selected' : '' }}>
                                    Product
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Report Type Filter -->
                    <div class="col-md-6 col-lg-3">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Report Type</label>
                            <select name="report_type" id="report_type" class="filter-select form-select">
                                <option value="">All Report Types</option>
                                <option value="sales"
                                    {{ request('report_type') == 'sales' ? 'selected' : '' }}>
                                    Sales
                                </option>
                                <option value="product"
                                    {{ request('report_type') == 'product' ? 'selected' : '' }}>
                                    Product
                                </option>
                                <option value="inventory"
                                    {{ request('report_type') == 'inventory' ? 'selected' : '' }}>
                                    Inventory
                                </option>
                                {{-- <option value="users"
                                    {{ request('report_type') == 'users' ? 'selected' : '' }}>
                                    Users
                                </option> --}}
                                <option value="all" {{ request('report_type') == 'all' ? 'selected' : '' }}>
                                    All
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Status Filter -->
                    <div class="col-md-6 col-lg-3">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Status</label>
                            <select name="status" id="status" class="filter-select form-select">
                                <option value="">All Status</option>
                                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>
                                    Active
                                </option>
                                <option value="inactive"
                                    {{ request('status') == 'inactive' ? 'selected' : '' }}>
                                    Inactive
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Sort By -->
                    <div class="col-md-6 col-lg-3">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Sort By</label>
                            <select name="sort_by" id="sort_by" class="filter-select form-select">
                                <option value="order"
                                    {{ request('sort_by', 'order') == 'order' ? 'selected' : '' }}>
                                    Order (Default)
                                </option>
                                <option value="newest" {{ request('sort_by') == 'newest' ? 'selected' : '' }}>
                                    Newest First
                                </option>
                                <option value="oldest" {{ request('sort_by') == 'oldest' ? 'selected' : '' }}>
                                    Oldest First
                                </option>
                                <option value="name_asc"
                                    {{ request('sort_by') == 'name_asc' ? 'selected' : '' }}>
                                    Name (A-Z)
                                </option>
                                <option value="name_desc"
                                    {{ request('sort_by') == 'name_desc' ? 'selected' : '' }}>
                                    Name (Z-A)
                                </option>
                                <option value="order_asc"
                                    {{ request('sort_by') == 'order_asc' ? 'selected' : '' }}>
                                    Order: Low to High
                                </option>
                                <option value="order_desc"
                                    {{ request('sort_by') == 'order_desc' ? 'selected' : '' }}>
                                    Order: High to Low
                                </option>
                            </select>
                        </div>
                    </div>
                </x-admin.list-filters>

                <div class="flex items-center justify-between gap10 flex-wrap mb-3">

                    <div class="action-buttons">
                        <a class="tf-button w-auto" href="{{ route('admin.signatures.create') }}">
                            <i class="icon-plus"></i>Add New Signature
                        </a>
                        <a class="tf-button style-2" href="{{ route('admin.signatures.archive') }}">
                            <i class="icon-archive"></i> Archived Signatures
                        </a>
                    </div>
                </div>

                {{-- Legend for Category & Status --}}
                <div class="d-flex flex-wrap justify-content-end mb-3 gap-2">
                    <div class="card border-0 shadow-sm px-3 py-2">
                        <div class="d-flex align-items-center flex-wrap gap-3 small">
                            {{-- <span class="text-muted fw-semibold me-2">Legend:</span> --}}

                            {{-- Category --}}
                            <div class="d-flex align-items-center gap-1">
                                <span class="badge badge-info">&nbsp;</span>
                                <span class="text-muted">Facility</span>
                            </div>

                            <div class="d-flex align-items-center gap-1">
                                <span class="badge badge-warning">&nbsp;</span>
                                <span class="text-muted">Product</span>
                            </div>

                            {{-- Active Status --}}
                            <div class="d-flex align-items-center gap-1 ms-3">
                                <span class="badge badge-success">&nbsp;</span>
                                <span class="text-muted">Active</span>
                            </div>

                            <div class="d-flex align-items-center gap-1">
                                <span class="badge badge-secondary">&nbsp;</span>
                                <span class="text-muted">Inactive</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-all-user g-table">
                    <div class="table-responsive">
                        <div class="mobile-cards d-block d-md-none" id="js-signatures-mobile-target">
                            @include('admin.signatures.partials.mobile')
                        </div>

                        <table class="table table-striped table-bordered d-none d-md-table">
                            <thead class="thead-light">
                                <tr>
                                    <th scope="col" class="col-label">Label</th>
                                    <th scope="col" class="col-name">Name</th>
                                    <th scope="col" class="col-position">Position</th>
                                    <th scope="col" class="col-category">Category</th>
                                    <th scope="col" class="col-report-type">Report Type</th>
                                    <th scope="col" class="col-order">Order</th>
                                    <th scope="col" class="col-status">Status</th>
                                    <th scope="col" class="col-action">Action</th>
                                </tr>
                            </thead>
                            <tbody id="js-signatures-partial-target">
                                @include('admin.signatures.partials.table')
                            </tbody>
                        </table>
                    </div>
                    <div class="divider"></div>
                    <div class="pagination-container" id="js-signatures-partial-target-pagination">
                        @include('admin.signatures.partials.pagination')
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/admin/signatures/index.css')
@endpush

@push('scripts')
    @pageData([
        'adminSignaturesIndexUrl' => route('admin.signatures.index'),
        'adminSignaturesCreateUrl' => route('admin.signatures.create'),
    ])
    @vite('resources/js/pages/admin/signatures/index.js')
@endpush
