@extends('layouts.admin')
@section('content')
    @vite('resources/css/pages/admin/products/edit.css')
    <!-- main-content-wrap -->
    <div class="main-content-inner">
        <!-- main-content-wrap -->
        <div class="main-content-wrap">
            <x-admin.page-header title="Edit Product" :crumbs="['Products' => route('admin.products'), 'Edit Product' => null]" />

            <!-- form-add-product -->
            <form class="tf-section-2 form-add-product" method="POST" enctype="multipart/form-data"
                action="{{ route('admin.product.update') }}">
                <input type="hidden" name="id" value="{{ $product->id }}" />
                <input type="hidden" name="redirect_to" value="{{ request('redirect_to') }}">

                @csrf
                @method('PUT')
                <!-- Product Basic Information -->
                <div class="wg-box">
                    <fieldset class="name">
                        <div class="body-title mb-10">Product name <span class="tf-color-1">*</span>
                        </div>
                        <input class="mb-10" type="text" placeholder="Enter product name" name="name" tabindex="0"
                            value="{{ $product->name }}" aria-required="true" required="">
                        <div class="text-tiny">Do not exceed 100 characters when entering the
                            product name.</div>
                    </fieldset>
                    @error('name')
                        <span class="alert alert-danger text-center">{{ $message }} </span>
                    @enderror

                    <fieldset class="sku">
                        <div class="body-title mb-10">SKU or barcode</div>
                        <input class="mb-10" type="text" name="sku" maxlength="60" placeholder="Optional" aria-label="SKU or barcode"
                            value="{{ old('sku', $product->sku) }}">
                    </fieldset>
                    @error('sku')
                        <span class="alert alert-danger text-center">{{ $message }}</span>
                    @enderror


                    <!-- Category Dropdown -->
                    <div class="gap22 cols">
                        <fieldset class="category">
                            <div class="body-title mb-10">Category <span class="tf-color-1">*</span></div>
                            <div class="select">
                                <select class="" name="category_id" required>
                                    <option value="">Choose category</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}"
                                            {{ $product->category_id == $category->id ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                        @if ($category->children)
                                            @foreach ($category->children as $child)
                                                <option value="{{ $child->id }}"
                                                    {{ $product->category_id == $child->id ? 'selected' : '' }}>
                                                    -- {{ $child->name }}
                                                </option>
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
                            <div class="body-title mb-10">Gender Category <span class="tf-color-1">*</span></div>
                            <div class="select">
                                <select class="" name="sex" required>
                                    <option value="">Choose gender category</option>
                                    <option value="male"
                                        {{ old('sex', $product->sex ?? '') === 'male' ? 'selected' : '' }}>Male</option>
                                    <option value="female"
                                        {{ old('sex', $product->sex ?? '') === 'female' ? 'selected' : '' }}>Female
                                    </option>
                                    <option value="all"
                                        {{ old('sex', $product->sex ?? '') === 'all' ? 'selected' : '' }}>All</option>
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
                            aria-required="true" required="">{{ $product->short_description }}</textarea>
                        <div class="text-tiny">Do not exceed 100 characters when entering the
                            product name.</div>
                    </fieldset>
                    @error('short_description')
                        <span class="alert alert-danger text-center">{{ $message }} </span>
                    @enderror


                    <fieldset class="description">
                        <div class="body-title mb-10">Description <span class="tf-color-1">*</span>
                        </div>
                        <textarea class="mb-10" name="description" placeholder="Description" tabindex="0" aria-required="true"
                            required="">{{ $product->description }}</textarea>
                        <div class="text-tiny">Do not exceed 100 characters when entering the
                            product name.</div>
                    </fieldset>
                    @error('description')
                        <span class="alert alert-danger text-center">{{ $message }} </span>
                    @enderror
                </div>

                <!-- Product Images and Attributes -->
                <div class="wg-box">
                    <fieldset>
                        <div class="body-title">Upload images <span class="tf-color-1">*</span></div>
                        <div class="upload-image flex-grow">
                            @if ($product->image)
                                <div class="item" id="imgpreview">
                                    <img src="{{ asset('uploads/products') }}/{{ $product->image }}" id="preview-img"
                                        class="effect8" alt="{{ $product->name }}">
                                    <button type="button" class="remove-upload" onclick="removeMainImage()">Remove</button>
                                </div>
                            @else
                                <div class="item" id="imgpreview" style="display:none">
                                    <img src="" id="preview-img" class="effect8" alt="">
                                    <button type="button" class="remove-upload" onclick="removeMainImage()">Remove</button>
                                </div>
                            @endif
                            <div id="upload-file" class="item up-load">
                                <label class="uploadfile" for="myFile">
                                    <span class="icon">
                                        <i class="icon-upload-cloud"></i>
                                    </span>
                                    <span class="body-text">Drop your images here or select <span class="tf-color">click
                                            to
                                            browse</span></span>
                                    <input type="file" id="myFile" name="image" accept="image/*">
                                </label>
                            </div>
                        </div>
                    </fieldset>
                    @error('image')
                        <span class="alert alert-danger text-center d-block mt-2">{{ $message }}</span>
                    @enderror

                    <fieldset>
                        <div class="body-title mb-10">Upload Gallery Images (Max 5 images)</div>
                        <div class="upload-image mb-16" id="gallery-container">
                            @if (!empty($product->images))
                                @php
                                    $existingImages = explode(',', $product->images);
                                    $existingImages = array_filter($existingImages, function ($img) {
                                        return file_exists(public_path('uploads/products/' . trim($img)));
                                    });
                                @endphp
                                @foreach ($existingImages as $img)
                                    <div class="item gitems" data-image="{{ trim($img) }}">
                                        <img src="{{ asset('uploads/products/' . trim($img)) }}" class="effect8"
                                            alt="Gallery Image" style="width: 100px; height: 100px; object-fit: cover;" />
                                        <button type="button" class="remove-upload"
                                            onclick="removeGalleryImage(this, '{{ trim($img) }}')">Remove</button>
                                    </div>
                                @endforeach
                            @endif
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
                    @error('images')
                        <span class="alert alert-danger text-center d-block mt-2">{{ $message }}</span>
                    @enderror
                    @error('images.*')
                        <span class="alert alert-danger text-center d-block mt-2">{{ $message }}</span>
                    @enderror
                    <div id="gallery-error" class="alert alert-danger text-center mt-2" style="display:none;"></div>



                    <div class="main-fields" id="main-fields" style="{{ $hasVariant ? 'display: none;' : '' }}">
                        <div class="cols gap22">
                            <fieldset class="name">
                                <div class="body-title mb-10">Price <span class="tf-color-1">*</span></div>
                                <input class="mb-10" type="text" placeholder="Enter price" name="price"
                                    tabindex="0" value="{{ $product->price }}" aria-required="true">
                            </fieldset>
                            @error('price')
                                <span class="alert alert-danger text-center">{{ $message }} </span>
                            @enderror


                            <fieldset class="name">
                                <div class="body-title mb-10">Quantity <span class="tf-color-1">*</span></div>
                                <input class="mb-10" type="text" placeholder="Enter quantity" name="quantity"
                                    tabindex="0" value="{{ $product->quantity }}" aria-required="true">
                            </fieldset>
                            @error('quantity')
                                <span class="alert alert-danger text-center">{{ $message }} </span>
                            @enderror
                        </div>


                    </div>


                    <!-- New Stock Status Fields -->
                    <fieldset class="stock-status">
                        <div class="body-title mb-10">Stock Status Quantities <span class="tf-color-1">*</span></div>
                        <div class="fields-container">
                            <div class="field">
                                <label>Reorder Quantity</label>
                                <input type="number" name="reorder_quantity" value="{{ $product->reorder_quantity }}"
                                    required>
                            </div>
                            {{-- <div class="field">
                                <label>Out of Stock Quantity</label>
                                <input type="number" name="outofstock_quantity"
                                    value="{{ $product->outofstock_quantity }}" required>
                            </div> --}}
                        </div>
                    </fieldset>
                    {{-- @error('instock_quantity')
                        <span class="alert alert-danger">{{ $message }} </span>
                    @enderror --}}
                    @error('reorder_quantity')
                        <span class="alert alert-danger">{{ $message }} </span>
                    @enderror
                    {{-- @error('outofstock_quantity')
                        <span class="alert alert-danger">{{ $message }} </span>
                    @enderror --}}


                    <fieldset class="name">
                        <div class="body-title mb-10">Featured</div>
                        <div class="select mb-10">
                            <select class="" name="featured">
                                <option value="0" {{ $product->featured == '0' ? 'selected' : '' }}>No</option>
                                <option value="1" {{ $product->featured == '1' ? 'selected' : '' }}>Yes</option>
                            </select>
                        </div>
                    </fieldset>
                    @error('featured')
                        <span class="alert alert-danger text-center">{{ $message }} </span>
                    @enderror
                    <div class="cols gap10">
                        <button class="tf-button w-full" type="submit">Edit Product</button>
                    </div>
                </div>

                <div class="wg-box">
                    <div class="gap22 cols">
                        <fieldset class="product-attribute">
                            <div class="body-title mb-10">Product Variant <span class="tf-color-1">*</span></div>
                            <div class="select">
                                <select class="" id="product_attribute_select">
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

                <div class="wg-box" id="container-box"
                    style="{{ $hasVariant && $product->attributeValues->count() > 0 ? 'display: block;' : 'display: none;' }}">
                    <div id="variant-fields-container" class="variant-scroll-container">
                        @foreach ($product->attributeValues as $variant)
                            <div class="variant-fields" data-variant-index="{{ $loop->index }}"
                                data-existing-variant-id="{{ $variant->id }}">
                                <div class="variant-header flex justify-between items-center mb-4">
                                    <h3 class="text-lg font-semibold">Variant {{ $loop->iteration }}</h3>
                                    <button type="button" class="archive-variant-btn btn btn-danger btn-sm"
                                        data-variant-index="{{ $loop->iteration }}">
                                        <i class="fas fa-archive"></i> Archive
                                    </button>
                                </div>
                                <div>
                                    <input type="hidden" name="product_attribute_id[]"
                                        value="{{ $variant->product_attribute_id }}">
                                    <input type="hidden" name="existing_variant_ids[]" value="{{ $variant->id }}">
                                    <fieldset class="name">
                                        <div class="body-title mb-10 my-4">Variant Name:</div>
                                        <input type="text" name="variant_name[]" class="form-control"
                                            value="{{ $variant->value }}" placeholder="Variant Name" required>
                                    </fieldset>
                                    <fieldset class="name">
                                        <div class="body-title mb-10 my-4">Variant Description (Optional):</div>
                                        <textarea class="mb-10" style="font-size: 14px;" name="variant_description[]"
                                            placeholder="Enter variant description (optional)" rows="3">{{ $variant->description }}</textarea>
                                    </fieldset>
                                    <fieldset class="name">
                                        <div class="body-title mb-10 my-4">Variant Price <span class="tf-color-1">*</span>
                                        </div>
                                        <input class="mb-10" type="text" placeholder="Enter price"
                                            name="variant_price[]" value="{{ $variant->price }}"
                                            placeholder="Variant Price" tabindex="0" aria-required="true" required>
                                    </fieldset>
                                    <fieldset class="name">
                                        <div class="body-title mb-10 my-4">Variant Quantity <span
                                                class="tf-color-1">*</span></div>
                                        <input type="number" name="variant_quantity[]" class="form-control"
                                            value="{{ $variant->quantity }}" placeholder="Variant Quantity" required>
                                    </fieldset>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- <div class="cols gap10">
                        <button class="tf-button w-full" type="submit">Edit Product</button>
                    </div> --}}
                </div>

                <!-- Submit Button -->
        </div>
        </form>
        <!-- /form-add-product -->
    </div>
    <!-- /main-content-wrap -->
    </div>
    <!-- /main-content-wrap -->
@endsection

@push('scripts')
    @vite('resources/js/pages/admin/products/edit.js')
@endpush
