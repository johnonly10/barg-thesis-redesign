@extends('layouts.admin')
@section('content')
    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Product Variant" :crumbs="['Product Attributes' => null]" />

            <div class="wg-box">
                <div class="d-flex align-items-end justify-content-end gap10 flex-wrap">
                    <a class="tf-button w-auto" href="{{ route('admin.product-attribute-add') }}"><i
                            class="icon-plus"></i>Add new</a>

                    <a class="tf-button style-2" href="{{ route('admin.archived-attributes') }}">
                        <i class="icon-archive"></i> Archived Attributes
                    </a>
                </div>
                <div class="wg-table table-all-user">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    {{-- <th style="width: 3%">#</th> --}}
                                    <th scope="col" style="width: 30%;">Product Variant</th>
                                    <th scope="col" style="width: 40%;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($attributes as $attribute)
                                    <tr>
                                        {{-- <td>{{ $attribute->id }}</td> --}}
                                        <td>
                                            <div class="name">
                                                <a href="#" class="body-title-2">{{ $attribute->name }}</a>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="list-icon-function">
                                                <a
                                                    href="{{ route('admin.product.attribute.edit', ['id' => $attribute->id]) }}">
                                                    <div class="item edit">
                                                        <i class="icon-edit-3"></i>
                                                    </div>
                                                </a>
                                                <form
                                                    action="{{ route('admin.product-attribute.archive', ['id' => $attribute->id]) }}"
                                                    method="POST">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="item text-danger archive">
                                                        <i class="icon-archive"></i>
                                                    </div>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="divider"></div>
                    <div class="flex items-center justify-between flex-wrap gap10 wgp-pagination">
                        {{ $attributes->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    @vite('resources/js/pages/admin/product-attributes/index.js')
@endpush
