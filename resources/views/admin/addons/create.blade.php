@extends('layouts.admin')
@section('content')
    @vite('resources/css/pages/admin/addons/create.css')

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Create New Add-on" :crumbs="['Add-ons' => route('admin.addons'), 'Create New Add-on' => null]" />

            <div class="addon-form-container">
                <form id="addonForm" action="{{ route('admin.addons.store') }}" method="POST">
                    @csrf

                    <div class="field-group">
                        <label class="field-label">
                            Add-on Name
                            <span class="required-asterisk">*</span>
                        </label>
                        <input class="field-input" type="text" placeholder="Enter addon name" name="name"
                            id="name" value="{{ old('name') }}" required>
                        @error('name')
                            <span class="error-message">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="field-group">
                        <label class="field-label">Description</label>
                        <textarea class="field-textarea" placeholder="Enter addon description" name="description" id="description">{{ old('description') }}</textarea>
                        @error('description')
                            <span class="error-message">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-grid">
                        <div class="field-group">
                            <label class="field-label">
                                Price Type
                                <span class="required-asterisk">*</span>
                            </label>
                            <select class="field-select" name="price_type" id="priceType" required>
                                <option value="">Select Price Type</option>
                                <option value="per_unit" {{ old('price_type') == 'per_unit' ? 'selected' : '' }}>Per Unit
                                </option>
                                <option value="flat_rate" {{ old('price_type') == 'flat_rate' ? 'selected' : '' }}>Flat Rate
                                </option>
                                <option value="per_night" {{ old('price_type') == 'per_night' ? 'selected' : '' }}>Per Night
                                    / Per Day</option>
                                <option value="per_item" {{ old('price_type') == 'per_item' ? 'selected' : '' }}>Per Item
                                </option>
                            </select>
                            @error('price_type')
                                <span class="error-message">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field-group">
                            <label class="field-label">
                                Base Price
                                <span class="required-asterisk">*</span>
                            </label>
                            <input class="field-input" type="number" step="0.01" min="0" placeholder="0.00"
                                name="base_price" id="base_price" value="{{ old('base_price') }}" required>
                            @error('base_price')
                                <span class="error-message">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="field-group">
                        <label class="field-label">
                            Billing Cycle
                            <span class="required-asterisk">*</span>
                        </label>
                        <select class="field-select" name="billing_cycle" id="billingCycle" required>
                            <option value="">Select Billing Cycle</option>
                            <option value="per_day" {{ old('billing_cycle', 'per_day') == 'per_day' ? 'selected' : '' }}>
                                Per Day</option>
                            <option value="per_contract" {{ old('billing_cycle') == 'per_contract' ? 'selected' : '' }}>Per
                                Contract</option>
                        </select>
                        @error('billing_cycle')
                            <span class="error-message">{{ $message }}</span>
                        @enderror
                    </div>

                    <input type="hidden" name="show" value="both">

                    <div id="conditionalFields">
                        <div id="perUnitFields" class="conditional-field">
                            <div class="checkbox-group">
                                <input class="checkbox-input" type="checkbox" id="is_available_unit" name="is_available"
                                    value="1" {{ old('is_available', true) ? 'checked' : '' }}>
                                <label class="checkbox-label" for="is_available_unit">
                                    Currently available
                                </label>
                            </div>

                            <div class="field-group" id="capacityField">
                                <label class="field-label">
                                    Capacity
                                    <span class="required-asterisk">*</span>
                                </label>
                                <input class="field-input" type="number" min="1" placeholder="Enter capacity"
                                    name="capacity" id="capacity" value="{{ old('capacity', 1) }}" required>
                                @error('capacity')
                                    <span class="error-message">{{ $message }}</span>
                                @enderror
                            </div>
                            <input type="hidden" name="quantity" id="hidden_quantity_unit" value="1">
                        </div>

                        <div id="flatRateFields" class="conditional-field">
                            <div class="checkbox-group">
                                <input class="checkbox-input" type="checkbox" id="is_available_flat" name="is_available"
                                    value="1" {{ old('is_available', true) ? 'checked' : '' }}>
                                <label class="checkbox-label" for="is_available_flat">
                                    Currently available
                                </label>
                            </div>

                            <div class="checkbox-group">
                                <input class="checkbox-input" type="checkbox" id="is_refundable_flat"
                                    name="is_refundable" value="1" {{ old('is_refundable') ? 'checked' : '' }}>
                                <label class="checkbox-label" for="is_refundable_flat">
                                    Refundable
                                </label>
                            </div>
                            <input type="hidden" name="quantity" id="hidden_quantity_flat" value="">
                        </div>

                        <div id="perNightFields" class="conditional-field">
                            <div class="checkbox-group">
                                <input class="checkbox-input" type="checkbox" id="is_available_night"
                                    name="is_available" value="1" {{ old('is_available', true) ? 'checked' : '' }}>
                                <label class="checkbox-label" for="is_available_night">
                                    Currently available
                                </label>
                            </div>

                            <div class="field-group" id="quantityNightField">
                                <label class="field-label">
                                    Quantity <span style="color:#64748b; font-weight:400;">(optional)</span>
                                </label>
                                <input class="field-input" type="number" min="1"
                                    placeholder="Enter quantity (optional)" name="quantity_night" id="quantity_night"
                                    value="{{ old('quantity_night') }}">
                                @error('quantity_night')
                                    <span class="error-message">{{ $message }}</span>
                                @enderror
                            </div>
                            <input type="hidden" name="quantity" id="hidden_quantity_night"
                                value="{{ old('quantity_night', 1) }}">
                        </div>

                        <div id="perItemFields" class="conditional-field">
                            <div class="checkbox-group">
                                <input class="checkbox-input" type="checkbox" id="is_available_item" name="is_available"
                                    value="1" {{ old('is_available', true) ? 'checked' : '' }}>
                                <label class="checkbox-label" for="is_available_item">
                                    Currently available
                                </label>
                            </div>

                            <div class="checkbox-group">
                                <input class="checkbox-input" type="checkbox" id="is_based_on_quantity_item"
                                    name="is_based_on_quantity" value="1"
                                    {{ old('is_based_on_quantity', true) ? 'checked' : '' }}>
                                <label class="checkbox-label" for="is_based_on_quantity_item">
                                    Based on quantity
                                </label>
                            </div>

                            <div class="field-group">
                                <label class="field-label">
                                    Quantity
                                    <span class="required-asterisk">*</span>
                                </label>
                                <input class="field-input" type="number" min="1" placeholder="Enter quantity"
                                    name="quantity_item" id="quantity_item" value="{{ old('quantity_item', 1) }}"
                                    required>
                                @error('quantity_item')
                                    <span class="error-message">{{ $message }}</span>
                                @enderror
                            </div>
                            <input type="hidden" name="quantity" id="hidden_quantity_item"
                                value="{{ old('quantity_item', 1) }}">
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="{{ route('admin.addons') }}" class="tf-button style-2">
                            Cancel
                        </a>
                        <button type="submit" class="tf-button" id="createAddonBtn" disabled>
                            Create Add-on
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/admin/addons/create.js')
@endpush
