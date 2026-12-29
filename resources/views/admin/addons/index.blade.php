@extends('layouts.admin')

@section('content')
    <x-loading-overlay />

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Add-ons" :crumbs="['Add-ons' => null]" />

            <div class="wg-box">
                <x-admin.list-filters search-id="addon-search" placeholder="Search addons by name, description, facility...">
                    <div class="col-md-6 col-lg-4">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Facility</label>
                            <select name="facility" id="facility" class="filter-select form-select">
                                <option value="">All Facilities</option>
                                @foreach ($facilities as $facility)
                                    <option value="{{ $facility->id }}"
                                        {{ request('facility') == $facility->id ? 'selected' : '' }}>
                                        {{ $facility->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Price Type</label>
                            <select name="price_type" id="price_type" class="filter-select form-select">
                                <option value="">All Price Types</option>
                                <option value="per_unit"
                                    {{ request('price_type') == 'per_unit' ? 'selected' : '' }}>Per Unit
                                </option>
                                <option value="flat_rate"
                                    {{ request('price_type') == 'flat_rate' ? 'selected' : '' }}>Flat Rate
                                </option>
                                <option value="per_night"
                                    {{ request('price_type') == 'per_night' ? 'selected' : '' }}>Per Night
                                </option>
                                <option value="per_item"
                                    {{ request('price_type') == 'per_item' ? 'selected' : '' }}>Per Item
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Availability</label>
                            <select name="availability" id="availability" class="filter-select form-select">
                                <option value="">All Status</option>
                                <option value="available"
                                    {{ request('availability') == 'available' ? 'selected' : '' }}>Available
                                </option>
                                <option value="unavailable"
                                    {{ request('availability') == 'unavailable' ? 'selected' : '' }}>
                                    Unavailable</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Refundable</label>
                            <select name="refundable" id="refundable" class="filter-select form-select">
                                <option value="">All</option>
                                <option value="yes" {{ request('refundable') == 'yes' ? 'selected' : '' }}>
                                    Refundable</option>
                                <option value="no" {{ request('refundable') == 'no' ? 'selected' : '' }}>
                                    Non-Refundable</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Billing Cycle</label>
                            <select name="billing_cycle" id="billing_cycle" class="filter-select form-select">
                                <option value="">All Cycles</option>
                                <option value="per_day"
                                    {{ request('billing_cycle') == 'per_day' ? 'selected' : '' }}>Per Day
                                </option>
                                <option value="per_contract"
                                    {{ request('billing_cycle') == 'per_contract' ? 'selected' : '' }}>Per
                                    Contract</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Sort By</label>
                            <select name="sort_by" id="sort_by" class="filter-select form-select">
                                <option value="newest"
                                    {{ request('sort_by', 'newest') == 'newest' ? 'selected' : '' }}>Newest
                                    First</option>
                                <option value="oldest" {{ request('sort_by') == 'oldest' ? 'selected' : '' }}>
                                    Oldest First</option>
                                <option value="name_asc"
                                    {{ request('sort_by') == 'name_asc' ? 'selected' : '' }}>Name (A-Z)
                                </option>
                                <option value="name_desc"
                                    {{ request('sort_by') == 'name_desc' ? 'selected' : '' }}>Name (Z-A)
                                </option>
                                <option value="price_low"
                                    {{ request('sort_by') == 'price_low' ? 'selected' : '' }}>Price: Low to
                                    High</option>
                                <option value="price_high"
                                    {{ request('sort_by') == 'price_high' ? 'selected' : '' }}>Price: High to
                                    Low</option>
                            </select>
                        </div>
                    </div>
                </x-admin.list-filters>

                <!-- Action Buttons -->
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div class="d-flex gap-2 flex-wrap">
                        <a class="tf-button w-auto" href="{{ route('admin.addons.create') }}">
                            <i class="icon-plus"></i>Add New Add-on
                        </a>
                        <a class="tf-button style-2" href="{{ route('admin.addons.archive') }}">
                            <i class="icon-archive"></i> Archived Add-ons
                        </a>
                    </div>
                </div>

                {{-- Legend for Status & Refundable --}}
                <div class="d-flex flex-wrap justify-content-end mb-3 gap-2">
                    <div class="card border-0 shadow-sm px-3 py-2">
                        <div class="d-flex align-items-center flex-wrap gap-3 small">
                            <span class="text-muted fw-semibold me-2">Legend:</span>

                            {{-- Status --}}
                            <div class="d-flex align-items-center gap-1">
                                <span class="badge badge-success">&nbsp;</span>
                                <span class="text-muted">Available</span>
                            </div>

                            <div class="d-flex align-items-center gap-1">
                                <span class="badge badge-secondary">&nbsp;</span>
                                <span class="text-muted">Unavailable</span>
                            </div>

                            {{-- Refundable --}}
                            <div class="d-flex align-items-center gap-1 ms-3">
                                <span class="badge badge-warning">&nbsp;</span>
                                <span class="text-muted">Refundable</span>
                            </div>

                            <div class="d-flex align-items-center gap-1">
                                <span class="badge badge-secondary">&nbsp;</span>
                                <span class="text-muted">Non-Refundable</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-all-user g-table">
                    <div class="table-responsive">
                        <div class="mobile-cards d-block d-md-none" id="js-addons-mobile-target">
                            @include('admin.addons.partials.mobile', ['addons' => $addons])
                        </div>

                        <table class="table table-striped table-bordered d-none d-md-table">
                            <thead class="thead-light">
                                <tr>
                                    <th scope="col" class="col-name">Name</th>
                                    <th scope="col" class="col-facility">Facility</th>
                                    <th scope="col" class="col-price">Price</th>
                                    <th scope="col" class="col-type">Price Type</th>
                                    <th scope="col" class="col-quantity">Quantity Based</th>
                                    <th scope="col" class="col-status">Status</th>
                                    <th scope="col" class="col-refundable">Refundable</th>
                                    <th scope="col" class="col-action">Action</th>
                                </tr>
                            </thead>
                            <tbody id="js-addons-partial-target">
                                @include('admin.addons.partials.table', ['addons' => $addons])
                            </tbody>
                        </table>
                    </div>
                    <div class="divider"></div>
                    <div class="pagination-container" id="js-addons-partial-target-pagination"
                        style="padding:15px 0;overflow:visible;min-height:60px;">
                        @include('admin.addons.partials.pagination', ['addons' => $addons])
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/admin/addons/index.css')
@endpush


@push('scripts')
    @pageData([
        'adminAddonsUrl' => route('admin.addons'),
    ])
    @vite('resources/js/pages/admin/addons/index.js')
@endpush

@push('scripts')
    @pageData([
        'adminAddonsCreateUrl' => route('admin.addons.create'),
    ])
@endpush
