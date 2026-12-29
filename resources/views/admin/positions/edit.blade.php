@extends('layouts.admin')
@section('content')
    @vite('resources/css/pages/admin/partials/entry-cards.css')

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Edit Position" :crumbs="['Positions' => route('positions.index'), 'Edit Position' => null]" />

            <div class="form-container">
                <form id="positionForm" action="{{ route('positions.update', $position->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div id="positions-container" class="positions-container">
                        <div class="position-card" id="position-0">
                            <div class="position-header">
                                <div class="position-number">1</div>
                                <h4 class="position-title">Edit Position</h4>
                            </div>

                            <div class="position-fields">
                                <div class="field-group">
                                    <label class="field-label">
                                        Position Name <span class="required-asterisk">*</span>
                                    </label>
                                    <input class="field-input @error('name') error @enderror" type="text"
                                        placeholder="Enter position name" name="name"
                                        value="{{ old('name', $position->name) }}" required>
                                    @error('name')
                                        <span class="error-message">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="field-group">
                                    <label class="field-label">
                                        Position Code <span class="required-asterisk">*</span>
                                    </label>
                                    <input class="field-input @error('code') error @enderror" type="text"
                                        placeholder="Enter position code" name="code"
                                        value="{{ old('code', $position->code) }}" required>
                                    @error('code')
                                        <span class="error-message">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="{{ route('positions.index') }}" class="tf-button style-2">
                            <i class="icon-x"></i> Cancel
                        </a>

                        <button class="tf-button w208" type="submit">
                            <i class="icon-save"></i> Update Position
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
