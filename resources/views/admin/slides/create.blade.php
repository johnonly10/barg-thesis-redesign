@extends('layouts.admin')
@section('content')


    <div class="main-content-inner">
        <!-- main-content-wrap -->
        <div class="main-content-wrap">
            <x-admin.page-header title="Slide" :crumbs="['Slides' => route('admin.slides'), 'New Slide' => null]" />
            <!-- new-category -->
            <div class="wg-box">
                @if ($errors->any())
                    <div class="container mx-auto">
                        <ul class="alert alert-danger text-start">
                            @foreach ($errors->all() as $error)
                                <li class="mb-5" style="font-size: 1.07rem;">{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <form class="form-new-product form-style-1" action="{{ route('admin.slide.store') }}" method="POST"
                    enctype="multipart/form-data" novalidate>
                    @csrf
                    <fieldset class="name">
                        <div class="body-title">Tagline <span class="tf-color-1">*</span></div>
                        <input class="flex-grow" type="text" placeholder="tagline" name="tagline"tabindex="0"
                            value="{{ old('tagline') }}" aria-required="true" required="">
                    </fieldset>


                    <fieldset class="name">
                        <div class="body-title">Title<span class="tf-color-1">*</span></div>
                        <input class="flex-grow" type="text" placeholder="title" name="title"tabindex="0"
                            value="{{ old('title') }}" aria-required="true" required="">
                    </fieldset>


                    <fieldset class="name">
                        <div class="body-title">Subtitle<span class="tf-color-1">*</span></div>
                        <input class="flex-grow" type="text" placeholder="subtitle" name="subtitle"tabindex="0"
                            value="{{ old('subtitle') }}" aria-required="true" required="">
                    </fieldset>


                    <fieldset class="name">
                        <div class="body-title">Link<span class="tf-color-1">*</span></div>
                        <input class="flex-grow" type="text" placeholder="link" name="link" tabindex="0"
                            value="{{ old('link') }}" aria-required="true" required="">
                    </fieldset>


                    <fieldset>
                        <div class="body-title">Upload images <span class="tf-color-1">*</span>
                        </div>
                        <div class="upload-image flex-grow">
                            <div class="item" id="imgpreview" style="display: none;">
                                <img src="{{ asset('images/upload/upload-1.png') }}" alt="" class="effect8" />
                            </div>
                            <div class="item up-load">
                                <label class="uploadfile" for="myFile">
                                    <span class="icon">
                                        <i class="icon-upload-cloud"></i>
                                    </span>
                                    <span class="body-text">Drop your images here or select <span class="tf-color">click to
                                            browse</span></span>
                                    <input type="file" id="myFile" name="image">
                                </label>
                            </div>
                        </div>
                    </fieldset>


                    <fieldset class="category">
                        <div class="body-title">Status</div>
                        <div class="select flex-grow">
                            <select class="" name="status">
                                <option>Select</option>
                                <option value="1" @if (old('status') == '1') selected @endif>Active</option>
                                <option value="0" @if (old('status') == '0') selected @endif>Inactive</option>
                            </select>
                        </div>
                    </fieldset>


                    <div class="bot">
                        <div></div>
                        <button class="tf-button w208" type="submit">Save</button>
                    </div>
                </form>
            </div>
            <!-- /new-category -->
        </div>
        <!-- /main-content-wrap -->
    </div>

@endsection

@push('scripts')
    @vite('resources/js/pages/admin/slides/create.js')
@endpush

