@extends('layouts.admin')

@section('content')
    @vite('resources/css/pages/admin/signatures/form.css')

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Create New Signature" :crumbs="['Signatures' => route('admin.signatures.index'), 'Create New Signature' => null]" />

            <div class="addon-form-container">
                <form id="signatureForm" action="{{ route('admin.signatures.store') }}" method="POST">
                    @csrf

                    <div class="form-grid">
                        <div class="field-group">
                            <label class="field-label">
                                Name
                                <span class="required-asterisk">*</span>
                            </label>
                            <input class="field-input" type="text" name="name" id="name" placeholder="Enter name"
                                value="{{ old('name') }}" required>
                            @error('name')
                                <span class="error-message">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field-group">
                            <label class="field-label">
                                Position
                                <span class="required-asterisk">*</span>
                            </label>
                            <input class="field-input" type="text" name="position" id="position"
                                placeholder="Enter position" value="{{ old('position') }}" required>
                            @error('position')
                                <span class="error-message">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="field-group">
                            <label class="field-label">
                                Category
                                <span class="required-asterisk">*</span>
                            </label>
                            <select class="field-select" name="category" id="category" required>
                                <option value="">Select Category</option>
                                <option value="facility" {{ old('category') == 'facility' ? 'selected' : '' }}>Facility
                                </option>
                                <option value="product" {{ old('category') == 'product' ? 'selected' : '' }}>Product
                                </option>
                            </select>
                            @error('category')
                                <span class="error-message">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field-group">
                            <label class="field-label">
                                Report Type
                                <span class="required-asterisk">*</span>
                            </label>
                            <select class="field-select" name="report_type" id="report_type" required>
                                <option value="">Select Report Type</option>
                                <option value="sales" {{ old('report_type') == 'sales' ? 'selected' : '' }}>Sales</option>
                                <option value="product" {{ old('report_type') == 'product' ? 'selected' : '' }}>Product
                                </option>
                                {{-- <option value="facility" {{ old('report_type') == 'facility' ? 'selected' : '' }}>Facility
                                </option> --}}
                                <option value="inventory" {{ old('report_type') == 'inventory' ? 'selected' : '' }}>
                                    Inventory</option>
                                {{-- <option value="users" {{ old('report_type') == 'users' ? 'selected' : '' }}>Users</option> --}}
                                <option value="all" {{ old('report_type') == 'all' ? 'selected' : '' }}>All</option>
                            </select>
                            @error('report_type')
                                <span class="error-message">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="field-group">
                            <label class="field-label">
                                Label
                                <span class="required-asterisk">*</span>
                            </label>
                            <input class="field-input" type="text" name="label" id="label"
                                placeholder="Noted by, approve by, etc.." value="{{ old('label') }}" required>
                            @error('label')
                                <span class="error-message">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- <div class="field-group">
                            <label class="field-label">
                                Order
                                <span class="required-asterisk">*</span>
                            </label>
                            <input class="field-input" type="number" name="order_by" id="order_by" min="0"
                                placeholder="Enter display order" value="{{ old('order_by', 0) }}" required>
                            @error('order_by')
                                <span class="error-message">{{ $message }}</span>
                            @enderror
                        </div> --}}
                    </div>

                    <div class="field-group">
                        <label class="field-label">Status</label>

                        <div class="checkbox-group">
                            <input class="checkbox-input" type="checkbox" id="is_active" name="is_active" value="1"
                                {{ old('is_active') ? 'checked' : '' }}>
                            <label class="checkbox-label" for="is_active">
                                Active
                            </label>
                        </div>

                        {{-- <div class="checkbox-group">
                            <input class="checkbox-input" type="checkbox" id="is_archived" name="is_archived" value="1"
                                {{ old('is_archived') ? 'checked' : '' }}>
                            <label class="checkbox-label" for="is_archived">
                                Archived
                            </label>
                        </div> --}}
                    </div>

                    <div class="form-actions">
                        <a href="{{ route('admin.signatures.index') }}" class="tf-button style-2">
                            Cancel
                        </a>
                        <button type="submit" class="tf-button" id="createSignatureBtn">
                            Create Signature
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/admin/signatures/create.js')
@endpush
