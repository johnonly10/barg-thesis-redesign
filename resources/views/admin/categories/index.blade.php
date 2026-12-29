@extends('layouts.admin')
@section('content')
    <x-loading-overlay />

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Categories" :crumbs="['Categories' => null]" />

            <div class="wg-box">
                <div class="flex items-center justify-between gap10 flex-wrap">
                    <div class="wg-filter flex-grow">
                        <form class="form-search" onsubmit="return false;">
                            <fieldset class="name">
                                <input type="text" id="category-search" placeholder="Search here..." name="search"
                                    aria-required="true" value="{{ request('search') }}">
                            </fieldset>
                            <div class="button-submit">
                                <button type="button" style="display:none;"><i class="icon-search"></i></button>
                            </div>
                        </form>
                    </div>

                    <a class="tf-button  w-auto" href="{{ route('admin.category.add') }}"><i class="icon-plus"></i>Add
                        new</a>
                    <a class="tf-button style-2" href="{{ route('admin.archived-categories') }}">
                        <i class="icon-archive"></i> Archived Categories</a>
                </div>
                <div class="d-flex justify-content-start mt-2">
                    <div class="legend d-flex align-items-center gap-3 small text-body-secondary" aria-label="Legend">
                        <span class="d-inline-flex align-items-center gap-3">
                            <div title="Blue - Subcategories" class="d-flex items-center gap-2">
                                <div class="box bg-primary"></div>
                                <p>No. of Subcategories</p>
                            </div>
                            <div title="Gray - Reserved" class="d-flex items-center gap-2">
                                <div class="box bg-secondary"></div>
                                <p>Subcategory Label</p>
                            </div>
                        </span>
                    </div>
                </div>

                <div class="table-all-user g-table">
                    <div class="table-responsive" id="js-categories-partial-target">
                        @include('admin.categories.partials.table', ['categories' => $categories])
                    </div>
                    <div class="divider"></div>
                    <div class="flex items-center justify-between flex-wrap gap10 wgp-pagination"
                        id="js-categories-partial-target-pagination">
                        @include('admin.categories.partials.pagination', ['categories' => $categories])
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/admin/categories/index.css')
@endpush

@push('scripts')
    @pageData([
        'adminCategoriesUrl' => route('admin.categories'),
    ])
    @vite('resources/js/pages/admin/categories/index.js')
@endpush
