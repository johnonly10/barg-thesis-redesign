@extends('layouts.admin')
@section('content')
    <div class="main-content-inner">
        <!-- main-content-wrap -->
        <div class="main-content-wrap">
            <x-admin.page-header title="Add Product Attribute" :crumbs="['Product Variant' => route('admin.product-attributes'), 'New Variant' => null]" />
            <!-- new-category -->
            <div class="wg-box">
                <form class="form-new-product form-style-1" action="{{ route('admin.product.attribute.store') }}"
                    method="POST" enctype="multipart/form-data">
                    @csrf

                    <fieldset class="name">
                        <div class="body-title">Variant Name <span class="tf-color-1">*</span></div>
                        <input class="flex-grow" type="text" placeholder="e.g. sizes, colours, flavors" name="name"
                            tabindex="0" value="{{ old('name') }}" aria-required="true" required="">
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
