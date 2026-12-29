@extends('layouts.admin')

@section('content')
    @vite('resources/css/pages/admin/partials/entry-cards.css')

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Positions" :crumbs="['Positions' => route('positions.index'), 'Add New Positions' => null]" />

            <div class="form-container">
                <form id="positionForm" action="{{ route('positions.store') }}" method="POST">
                    @csrf
                    <div id="positions-container" class="positions-container">
                        <div class="position-card" id="position-0">
                            <div class="position-header">
                                <div class="position-number">1</div>
                                <h4 class="position-title">Position #1</h4>
                                <button type="button" class="remove-position" data-id="0">
                                    <i class="icon-trash-2"></i>
                                    Remove
                                </button>
                            </div>

                            <div class="position-fields">
                                <div class="field-group">
                                    <label class="field-label">
                                        Position Name
                                        <span class="required-asterisk">*</span>
                                    </label>
                                    <input class="field-input" type="text" placeholder="Enter position name"
                                        name="positions[0][name]" tabindex="0" value="{{ old('positions.0.name') }}"
                                        aria-required="true" required>
                                    @error('positions.0.name')
                                        <span class="error-message">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="field-group">
                                    <label class="field-label">
                                        Position Code
                                        <span class="required-asterisk">*</span>
                                    </label>
                                    <input class="field-input" type="text" placeholder="Enter position code"
                                        name="positions[0][code]" tabindex="0" value="{{ old('positions.0.code') }}"
                                        aria-required="true" required>
                                    @error('positions.0.code')
                                        <span class="error-message">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="button" id="add-position" class="add-position-btn">
                            <i class="icon-plus"></i>
                            Add Another Position
                        </button>

                        <button class="tf-button w208" type="submit">
                            <i class="icon-save"></i>
                            Save All Positions
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/admin/positions/create.js')
@endpush
