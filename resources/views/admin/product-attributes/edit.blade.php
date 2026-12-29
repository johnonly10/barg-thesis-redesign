@extends('layouts.admin')
@section('content')
    <div class="main-content-inner">
        <!-- main-content-wrap -->
        <div class="main-content-wrap">
            <x-admin.page-header title="Edit Product Attribute" :crumbs="['Product Variant' => route('admin.product-attributes'), 'Edit Variant' => null]" />
            <!-- new-category -->
            <div class="wg-box">
                <form class="form-new-product form-style-1" action="{{ route('admin.product.attribute.update') }}"
                    method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="id" value="{{ $attribute->id }}" />
                    <fieldset class="name">
                        <div class="body-title">Attribute Name <span class="tf-color-1">*</span></div>
                        <input class="flex-grow" type="text" placeholder="Attribute name" name="name" tabindex="0"
                            value="{{ $attribute->name }}" aria-required="true" required="">
                    </fieldset>
                    @error('name')
                        <span class="alert alert-danger text-center">{{ $message }} </span>
                    @enderror
                    <div class="bot">
                        <div></div>
                        <button class="tf-button w208" type="submit">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/admin/product-attributes/form.js')
@endpush
