@extends('layouts.admin')
@section('content')
    @vite('resources/css/pages/admin/facilities/form.css')
    <!-- main-content-wrap -->
    <div class="main-content-inner">
        <!-- main-content-wrap -->
        <div class="main-content-wrap">
            <x-admin.page-header title="Edit Facility" :crumbs="['Facility' => route('admin.facilities.index'), 'Edit Facility' => null]" />
            <!-- form-add-rental -->
            @if ($errors->any())
                <div class="alert alert-danger mb-4">
                    <h6><i class="fas fa-exclamation-triangle me-2"></i>Please fix the following errors:</h6>
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <form action="{{ route('admin.facilities.update', $facility->id) }}" id="facilityForm"
                class="tf-section-2 form-update-rental" method="POST" enctype="multipart/form-data">
                @csrf
                @if (isset($facility))
                    @method('PUT')
                @endif
                {{-- <input type="hidden" id="facilityAttributesJson" name="facility_attributes_json">
                <input type="hidden" id="pricesJson" name="prices_json"> --}}
                <input type="hidden" id="facilityAttributesJson" name="facility_attributes_json"
                    value='@json($facilityAttributes ?? [])'>
                <input type="hidden" id="pricesJson" name="prices_json" value='@json($prices ?? [])'>

                @include('admin.facilities.partials.basic-info')

                @include('admin.facilities.partials.media-upload')

                <div class="wg-box" id="roomBox">
                    @include('admin.facilities.partials.room-management')
                    <x-admin.addon-selector :addons="$addons" :facility="$facility" />
                </div>

                <div class="wg-box" id="priceBox">

                    @include('admin.facilities.partials.pricing-management')
                    {{-- <x-discounts.discount-selector :discounts="$discounts" :facility="$facility" /> --}}
                    <div class="cols gap10">
                        <button id="facilitySubmitBtn" class="tf-button w-full" type="submit">
                            <span class="btn-text">Edit Facility</span>
                        </button>
                    </div>
                </div>

                <!-- Modal for Adding Prices -->
                @include('admin.facilities.partials.modals.add-price-modal')
                {{-- @include('_unused.admin.facilities.partials.addons-selection') --}}
                {{-- @include('_unused.admin.facilities.partials.addons-selection', [
                    'facility' => $facility,
                    'addons' => $addons,
                ]) --}}

            </form>


            <!-- /form-add-rental -->
        </div>
        <!-- /main-content-wrap -->
    </div>
    <!-- /main-content-wrap -->
    @include('admin.facilities.partials.modals.bulk-rooms-modal')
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
    @vite('resources/js/pages/admin/facilities/edit.js')
@endpush
