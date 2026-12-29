@extends('layouts.admin')
@section('content')
    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Archived Categories" :crumbs="['Categories' => route('admin.categories'), 'Archived Categories' => null]" />

            <div class="wg-box">
                <div class="flex items-center justify-between gap10 flex-wrap">
                    <div class="wg-filter flex-grow">
                        {{-- <form class="form-search">
                            <fieldset class="name">
                                <input type="text" placeholder="Search here..." class="" name="name"
                                    tabindex="2" value="" aria-required="true" required="">
                            </fieldset>
                        </form> --}}
                    </div>
                </div>
                <div class="table-all-user table-responsive">
                    <div class="">
                        <table class="table table-striped table-bordered">
                            <thead class="thead-ligth">
                                <tr>
                                    <th scope="col"style="width: 70%;">Name</th>
                                    <th scope="col"style="width: 30%;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($archivedCategories as $category)
                                    <!-- Parent Category -->
                                    <tr data-toggle="collapse" data-target=".children-of-{{ $category->id }}"
                                        class="clickable-row">
                                        <td class="pname" style="width: 100%">
                                            <div class="image">
                                                <img src="{{ $category->imageUrl() }}"
                                                    alt="{{ $category->name }}" class="image">
                                            </div>
                                            <div class="name">
                                                <strong>{{ $category->name }}</strong>
                                                @if ($category->archivedChildren && $category->archivedChildren->count() > 0)
                                                    <span class="badge badge-primary ml-2">Parent</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <div class="list-icon-function">
                                                <form
                                                    action="{{ route('admin.category.restore', ['id' => $category->id]) }}"
                                                    method="POST">
                                                    @csrf
                                                    @method('PUT')
                                                    <button class="btn btn-lg btn-success restore">
                                                        <i class="icon-rotate-ccw"></i> Restore
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- Child Categories (archived with parent) -->
                                    @if ($category->archivedChildren && $category->archivedChildren->count() > 0)
                                        @foreach ($category->archivedChildren as $childCategory)
                                            <tr class="collapse children-of-{{ $category->id }} bg-light text-muted">

                                                <td>
                                                    <div class="d-flex align-items-center pl-4">
                                                        <img src="{{ $childCategory->imageUrl() }}"
                                                            alt="{{ $childCategory->name }}" class="img-fluid rounded mr-2"
                                                            style="max-height: 30px;">
                                                        <div>
                                                            <strong>{{ $childCategory->name }}</strong>
                                                            <span class="badge badge-warning ml-2">Subcategory</span>
                                                        </div>
                                                    </div>
                                                </td>
                                                {{-- <td>
                                                    <form
                                                        action="{{ route('admin.category.restore', $childCategory->id) }}"
                                                        method="POST">
                                                        @csrf @method('PUT')
                                                        <button class="btn btn-lg btn-success restore">
                                                            <i class="icon-rotate-ccw"></i> Restore
                                                        </button>
                                                    </form>
                                                </td> --}}
                                            </tr>
                                        @endforeach
                                    @endif
                                @endforeach

                                @if (isset($orphanedChildren) && $orphanedChildren->count() > 0)
                                    <tr class="bg-info-light">
                                        <td colspan="2" class="text-center py-2">
                                            <strong>Detached Archived Subcategories</strong>
                                        </td>
                                    </tr>
                                    @foreach ($orphanedChildren as $orphan)
                                        <tr class="bg-light">
                                            <td>
                                                <div class="d-flex align-items-center pl-4">
                                                    <img src="{{ $orphan->imageUrl() }}"
                                                        alt="{{ $orphan->name }}" class="img-fluid rounded mr-2"
                                                        style="max-height: 30px;">
                                                    <div>
                                                        <strong>{{ $orphan->name }}</strong>
                                                        <span class="badge badge-info ml-2">Detached Subcategory</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <form action="{{ route('admin.category.restore', $orphan->id) }}"
                                                    method="POST">
                                                    @csrf @method('PUT')
                                                    <button class="btn btn-lg btn-success restore">
                                                        <i class="icon-rotate-ccw"></i> Restore
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                        </table>
                    </div>
                    <div class="divider"></div>
                    <div class="flex items-center justify-between flex-wrap gap10 wgp-pagination">
                        {{ $archivedCategories->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    @vite('resources/js/pages/admin/categories/archive.js')
@endpush
