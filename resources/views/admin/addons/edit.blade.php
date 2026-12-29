@extends('layouts.admin')
@section('content')
    @vite('resources/css/pages/admin/addons/edit.css')

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Edit Add-on" :crumbs="['Add-ons' => route('admin.addons'), 'Edit Add-on' => null]" />

            <div class="addon-form-container">
                <form id="addonForm" action="{{ route('admin.addons.update', $addon->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="field-group">
                        <label class="field-label">Add-on Name <span class="required-asterisk">*</span></label>
                        <input class="field-input" type="text" placeholder="Enter addon name" name="name"
                            value="{{ old('name', $addon->name) }}" required>
                        @error('name')
                            <span class="error-message">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="field-group">
                        <label class="field-label">Description</label>
                        <textarea class="field-textarea" placeholder="Enter addon description" name="description">{{ old('description', $addon->description) }}</textarea>
                        @error('description')
                            <span class="error-message">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-grid">
                        <div class="field-group">
                            <label class="field-label">Price Type <span class="required-asterisk">*</span></label>
                            <select class="field-select" name="price_type" id="priceType" required>
                                <option value="">Select Price Type</option>
                                <option value="per_unit"
                                    {{ old('price_type', $addon->price_type) == 'per_unit' ? 'selected' : '' }}>Per Unit
                                </option>
                                <option value="flat_rate"
                                    {{ old('price_type', $addon->price_type) == 'flat_rate' ? 'selected' : '' }}>Flat Rate
                                </option>
                                <option value="per_night"
                                    {{ old('price_type', $addon->price_type) == 'per_night' ? 'selected' : '' }}>Per Night /
                                    Per Day</option>
                                <option value="per_item"
                                    {{ old('price_type', $addon->price_type) == 'per_item' ? 'selected' : '' }}>Per Item
                                </option>
                            </select>
                            @error('price_type')
                                <span class="error-message">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field-group">
                            <label class="field-label">Base Price <span class="required-asterisk">*</span></label>
                            <input class="field-input" type="number" step="0.01" min="0" placeholder="0.00"
                                name="base_price" value="{{ old('base_price', $addon->base_price) }}" required>
                            @error('base_price')
                                <span class="error-message">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="field-group">
                        <label class="field-label">Billing Cycle <span class="required-asterisk">*</span></label>
                        <select class="field-select" name="billing_cycle" id="billingCycle" required>
                            <option value="">Select Billing Cycle</option>
                            <option value="per_day"
                                {{ old('billing_cycle', $addon->billing_cycle) == 'per_day' ? 'selected' : '' }}>Per Day
                            </option>
                            <option value="per_contract"
                                {{ old('billing_cycle', $addon->billing_cycle) == 'per_contract' ? 'selected' : '' }}>Per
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
                                    value="1" {{ old('is_available', $addon->is_available) ? 'checked' : '' }}>
                                <label class="checkbox-label" for="is_available_unit">Currently available</label>
                            </div>
                            <div class="field-group" id="capacityFieldGroup">
                                <label class="field-label">Capacity <span class="required-asterisk">*</span></label>
                                <input class="field-input" type="number" min="1" placeholder="Enter capacity"
                                    name="capacity" id="capacity" value="{{ old('capacity', $addon->capacity ?? 1) }}"
                                    required>
                                @error('capacity')
                                    <span class="error-message">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div id="flatRateFields" class="conditional-field">
                            <div class="checkbox-group">
                                <input class="checkbox-input" type="checkbox" id="is_available_flat" name="is_available"
                                    value="1" {{ old('is_available', $addon->is_available) ? 'checked' : '' }}>
                                <label class="checkbox-label" for="is_available_flat">Currently available</label>
                            </div>
                            <div class="checkbox-group">
                                <input class="checkbox-input" type="checkbox" id="is_refundable_flat"
                                    name="is_refundable" value="1"
                                    {{ old('is_refundable', $addon->is_refundable) ? 'checked' : '' }}>
                                <label class="checkbox-label" for="is_refundable_flat">Refundable</label>
                            </div>
                        </div>

                        <div id="perNightFields" class="conditional-field">
                            <div class="checkbox-group">
                                <input class="checkbox-input" type="checkbox" id="is_available_night"
                                    name="is_available" value="1"
                                    {{ old('is_available', $addon->is_available) ? 'checked' : '' }}>
                                <label class="checkbox-label" for="is_available_night">Currently available</label>
                            </div>
                            <div class="field-group" id="quantityNightField">
                                <label class="field-label">Quantity <span
                                        style="color:#64748b;font-weight:400">(optional)</span></label>
                                <input class="field-input" type="number" min="1"
                                    placeholder="Enter quantity (optional)" name="quantity" id="quantity_night"
                                    value="{{ old('quantity', $addon->price_type === 'per_night' ? $addon->quantity : null) }}">
                                @error('quantity')
                                    <span class="error-message">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div id="perItemFields" class="conditional-field">
                            <div class="checkbox-group">
                                <input class="checkbox-input" type="checkbox" id="is_available_item" name="is_available"
                                    value="1" {{ old('is_available', $addon->is_available) ? 'checked' : '' }}>
                                <label class="checkbox-label" for="is_available_item">Currently available</label>
                            </div>
                            <div class="checkbox-group">
                                <input class="checkbox-input" type="checkbox" id="is_based_on_quantity_item"
                                    name="is_based_on_quantity" value="1"
                                    {{ old('is_based_on_quantity', $addon->is_based_on_quantity) ? 'checked' : '' }}>
                                <label class="checkbox-label" for="is_based_on_quantity_item">Based on quantity</label>
                            </div>
                            <div class="field-group">
                                <label class="field-label">Quantity <span class="required-asterisk">*</span></label>
                                <input class="field-input" type="number" min="1" placeholder="Enter quantity"
                                    name="quantity" id="quantity_item"
                                    value="{{ old('quantity', $addon->price_type === 'per_item' ? $addon->quantity ?? 1 : null) }}"
                                    {{ old('price_type', $addon->price_type) == 'per_item' ? 'required' : '' }}>
                                @error('quantity')
                                    <span class="error-message">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="{{ route('admin.addons') }}" class="tf-button style-2">Cancel</a>
                        <button type="submit" class="update-btn">Update Add-on</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/admin/addons/edit.js')
@endpush
