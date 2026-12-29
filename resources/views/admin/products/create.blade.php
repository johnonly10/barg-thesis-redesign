@extends('layouts.admin')
@section('content')
    @vite('resources/css/pages/admin/products/create.css')

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Add Product" :crumbs="['Products' => route('admin.products'), 'Add Product' => null]" />

            <form class="tf-section-2 form-add-product" method="POST" enctype="multipart/form-data"
                action="{{ route('admin.product.store') }}" novalidate>
                @csrf

                <div class="wg-box">
                    <fieldset class="name">
                        <div class="body-title mb-10">Product Name <span class="tf-color-1">*</span></div>
                        <input class="mb-10" type="text" placeholder="Enter product name" name="name" tabindex="0"
                            value="{{ old('name') }}" aria-required="true" required="" id="product-name">
                    </fieldset>
                    @error('name')
                        <span class="alert alert-danger text-center">{{ $message }} </span>
                    @enderror

                    <fieldset class="sku">
                        <div class="body-title mb-10">SKU or barcode</div>
                        <input class="mb-10" type="text" name="sku" maxlength="60" placeholder="Optional" aria-label="SKU or barcode"
                            value="{{ old('sku') }}">
                    </fieldset>
                    @error('sku')
                        <span class="alert alert-danger text-center">{{ $message }}</span>
                    @enderror

                    <div class="gap22 cols">
                        <fieldset class="category">
                            <div class="body-title mb-10">Category <span class="tf-color-1">*</span></div>
                            <div class="select">
                                <select class="" name="category_id" required id="category-select">
                                    <option value="">Choose category</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}"
                                            {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                            {{ $category->name }}</option>
                                        @if ($category->children)
                                            @foreach ($category->children as $child)
                                                <option value="{{ $child->id }}"
                                                    {{ old('category_id') == $child->id ? 'selected' : '' }}>&nbsp; &nbsp;
                                                    &rarrhk;
                                                    {{ $child->name }}</option>
                                            @endforeach
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                        </fieldset>
                    </div>
                    @error('category_id')
                        <span class="alert alert-danger text-center">{{ $message }} </span>
                    @enderror

                    {{-- <div class="gap22 cols">
                        <fieldset class="sex">
                            <div class="body-title mb-10">Sex Category <span class="tf-color-1">*</span></div>
                            <div class="select">
                                <select class="" name="sex" required id="sex-select">
                                    <option value="">Choose Sex category</option>
                                    <option value="male" {{ old('sex') === 'male' ? 'selected' : '' }}>Male</option>
                                    <option value="female" {{ old('sex') === 'female' ? 'selected' : '' }}>Female</option>
                                    <option value="all" {{ old('sex') === 'all' ? 'selected' : '' }}>All</option>
                                </select>
                            </div>
                        </fieldset>
                    </div>
                    @error('sex')
                        <span class="alert alert-danger text-center">{{ $message }} </span>
                    @enderror --}}

                    <fieldset class="shortdescription">
                        <div class="body-title mb-10">Short Description <span class="tf-color-1">*</span></div>
                        <textarea class="mb-10 ht-150" name="short_description" placeholder="Short Description" tabindex="0"
                            aria-required="true" required="" id="short-description">{{ old('short_description') }}</textarea>
                    </fieldset>
                    @error('short_description')
                        <span class="alert alert-danger text-center">{{ $message }} </span>
                    @enderror

                    <fieldset class="description">
                        <div class="body-title mb-10">Description <span class="tf-color-1">*</span></div>
                        <textarea class="mb-10" name="description" placeholder="Description" tabindex="0" aria-required="true" required=""
                            id="description">{{ old('description') }}</textarea>
                    </fieldset>
                    @error('description')
                        <span class="alert alert-danger text-center">{{ $message }} </span>
                    @enderror
                </div>

                <div class="wg-box">
                    <fieldset>
                        <div class="body-title">Upload Main Image <span class="tf-color-1">*</span></div>
                        <div class="upload-image flex-grow">
                            <div class="item" id="imgpreview" style="{{ old('image') ? '' : 'display:none' }}">
                                <img src="{{ asset('images/upload/upload-1.png') }}" id="preview-img"
                                    class="effect8" alt="">
                                <button type="button" class="remove-upload"
                                    onclick="removeUpload('imgpreview', 'myFile')">Remove</button>
                            </div>
                            <div id="upload-file" class="item up-load">
                                <label class="uploadfile" for="myFile">
                                    <span class="icon">
                                        <i class="icon-upload-cloud"></i>
                                    </span>
                                    <span class="body-text">Select your images here or click to browse</span>
                                    <input type="file" id="myFile" name="image" accept="image/*" required>
                                </label>
                            </div>
                        </div>
                    </fieldset>
                    @error('image')
                        <span class="alert alert-danger text-center">{{ $message }} </span>
                    @enderror

                    <fieldset>
                        <div class="body-title mb-10">Upload Gallery Images (Max 5 images)</div>
                        <div class="upload-image mb-16 flex-grow" id="gallery-container">
                            <div id="galUpload" class="item up-load">
                                <label class="uploadfile" for="gFile">
                                    <span class="icon">
                                        <i class="icon-upload-cloud"></i>
                                    </span>
                                    <span class="text-tiny">Drop your images here or select <span class="tf-color">click
                                            to browse</span></span>
                                    <input type="file" id="gFile" name="images[]" accept="image/*" multiple>
                                </label>
                            </div>
                        </div>
                    </fieldset>
                    <div id="gallery-error" class="error-message"></div>
                    @error('images')
                        <span class="alert alert-danger text-center">{{ $message }} </span>
                    @enderror

                    <!-- **Added Stock Status Fields Above Featured Field** -->
                    <div class="cols gap22">
                        <fieldset class="stock_status">
                            <div class="body-title mb-10">Stock Status <span class="tf-color-1">*</span></div>
                            <div class="stock-status-container">
                                <div class="stock-status-item">
                                    <label for="reorder_quantity">Reorder Quantity:</label>
                                    <input type="number" id="reorder_quantity" name="reorder_quantity" min="0"
                                        value="{{ old('reorder_quantity', 0) }}" required>
                                </div>
                                {{-- <div class="stock-status-item">
                                    <label for="outofstock_quantity">Out of Stock Quantity:</label>
                                    <input type="number" id="outofstock_quantity" name="outofstock_quantity"
                                        min="0" value="{{ old('outofstock_quantity', 0) }}" required>
                                </div> --}}
                            </div>
                        </fieldset>
                        {{-- @error('instock_quantity')
                            <span class="alert alert-danger text-center">{{ $message }} </span>
                        @enderror --}}
                        @error('reorder_quantity')
                            <span class="alert alert-danger text-center">{{ $message }} </span>
                        @enderror
                        {{-- @error('outofstock_quantity')
                            <span class="alert alert-danger text-center">{{ $message }} </span>
                        @enderror --}}
                    </div>
                    <!-- **End of Stock Status Fields** -->

                    <div class="main-fields">
                        <div class="cols gap22">
                            <fieldset class="name">
                                <div class="body-title mb-10">Price <span class="tf-color-1 price-required">*</span></div>
                                <input class="mb-10" type="text" placeholder="Enter price" name="price"
                                    tabindex="0" value="{{ old('price') }}" aria-required="true" id="product-price">
                            </fieldset>
                            @error('price')
                                <span class="alert alert-danger text-center">{{ $message }} </span>
                            @enderror

                            <fieldset class="name">
                                <div class="body-title mb-10">Quantity <span class="tf-color-1 quantity-required">*</span>
                                </div>
                                <input class="mb-10" type="text" placeholder="Enter quantity" name="quantity"
                                    tabindex="0" value="{{ old('quantity') }}" aria-required="true"
                                    id="product-quantity">
                            </fieldset>
                            @error('quantity')
                                <span class="alert alert-danger text-center">{{ $message }} </span>
                            @enderror
                        </div>
                    </div>

                    <!-- **Featured Field (Moved Below Stock Status Fields)** -->
                    <div class="cols gap22">
                        <fieldset class="name">
                            <div class="body-title mb-10">Featured</div>
                            <div class="select mb-10">
                                <select class="" name="featured">
                                    <option value="0" {{ old('featured') == '0' ? 'selected' : '' }}>No</option>
                                    <option value="1" {{ old('featured') == '1' ? 'selected' : '' }}>Yes</option>
                                </select>
                            </div>
                        </fieldset>
                        @error('featured')
                            <span class="alert alert-danger text-center">{{ $message }} </span>
                        @enderror
                    </div>
                    <!-- **End of Featured Field** -->

                    <!-- Submit Button -->
                    <div class="cols gap10">
                        <button class="tf-button w-full" type="submit" id="submit-btn" disabled>Add Product</button>
                    </div>
                </div>

                <div class="wg-box">
                    <div class="gap22 cols">
                        <fieldset class="product-attribute">
                            <div class="body-title mb-10">Product Variant <span class="tf-color-1">*</span></div>
                            <div class="select">
                                <select class="" id="product-select">
                                    <option value="">Select Attribute</option>
                                    @foreach ($productAttributes as $attribute)
                                        <option value="{{ $attribute->id }}">{{ $attribute->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </fieldset>
                    </div>
                    @error('product_attribute_id')
                        <span class="alert alert-danger text-center">{{ $message }} </span>
                    @enderror
                    <div class="cols gap22">
                        <button type="button" id="add-variant-btn" class="btn btn-primary">Add Variant</button>
                    </div>
                </div>

                <div class="wg-box" id="container-box" style="display: none">
                    <div id="variant-fields-container" class="variant-scroll-container"></div>
                </div>

                {{-- <div class="wg-box">
                    <div class="gap22 cols">
                        <fieldset class="product-attribute">
                            <div class="body-title mb-10">Product Variant <span class="tf-color-1">*</span></div>
                            <div class="select">
                                <select class="" id="product-select">
                                    <option value="">Select Attribute</option>
                                    @foreach ($productAttributes as $attribute)
                                        <option value="{{ $attribute->id }}">{{ $attribute->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </fieldset>
                    </div>
                    @error('product_attribute_id')
                        <span class="alert alert-danger text-center">{{ $message }} </span>
                    @enderror

                    <div class="cols gap22">
                        <button type="button" id="add-variant-btn" class="btn btn-primary">Add Variant</button>
                    </div>
                </div>

                <div class="wg-box" id="container-box" style="display: none">
                    <div id="variant-fields-container"></div>
                </div> --}}
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/admin/products/create.js')
@endpush
