@extends('layouts.admin')
@section('content')
    @vite('resources/css/pages/admin/facilities/form.css')
    <!-- main-content-wrap -->
    <div class="main-content-inner">
        <!-- main-content-wrap -->
        <div class="main-content-wrap">
            <x-admin.page-header title="Add Facility" :crumbs="['Facility' => route('admin.facilities.index'), 'Add Facility' => null]" />
            <!-- form-add-rental -->
            <form action="{{ route('admin.facilities.store') }}" id="facilityForm" class="tf-section-2 form-add-rental"
                method="POST" enctype="multipart/form-data">
                @csrf
                @if (isset($facility))
                    @method('PUT')
                @endif
                <input type="hidden" id="facilityAttributesJson" name="facility_attributes_json">
                <input type="hidden" id="pricesJson" name="prices_json">


                @include('admin.facilities.partials.basic-info')

                @include('admin.facilities.partials.media-upload')

                <div class="wg-box" id="roomBox">
                    @include('admin.facilities.partials.room-management')
                    <div class="mt-3">
                        <x-admin.addon-selector :addons="$addons" />
                    </div>
                </div>

                <div class="wg-box" id="priceBox">

                    @include('admin.facilities.partials.pricing-management')
                    {{-- <x-discounts.discount-selector :discounts="$discounts" /> --}}


                    <div class="cols gap10">
                        <button id="facilitySubmitBtn" class="tf-button w-full" type="submit">
                            <span class="btn-text">Create Facility</span>
                        </button>
                    </div>
                </div>
                @include('admin.facilities.partials.modals.add-price-modal')
            </form>
        </div>

    </div>
    @include('admin.facilities.partials.modals.bulk-rooms-modal')
    {{-- @include('_unused.admin.facilities.partials.modals.add-addon-modal') --}}
@endsection

@push('scripts')
    @pageData([
        'hasValidationErrors' => $errors->any() ?? null,
        'isEditMode' => (isset($facility) ? 'true' : 'false') === 'true',
        'facilityAttributes' => $facilityAttributes ?? [],
        'prices' => $prices ?? [],
        'oldFacilityAttributesJson' => old('facility_attributes_json', '[]'),
        'oldPricesJson' => old('prices_json', '[]'),
    ])
    <script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.2/tinymce.min.js"></script>
    @vite('resources/js/pages/admin/facilities/create.js')
@endpush
