    @extends('layouts.admin')
    @section('content')
    @vite('resources/css/pages/admin/partials/entry-cards.css')

        <div class="main-content-inner">
            <div class="main-content-wrap">
                <x-admin.page-header title="Colleges" :crumbs="['Colleges' => route('admin.colleges.index'), 'Add New Colleges' => null]" />

                <div class="form-container">
                    <form id="collegeForm" action="{{ route('admin.colleges.store') }}" method="POST">
                        @csrf
                        <div id="colleges-container" class="colleges-container">
                            <div class="college-card" id="college-0">
                                <div class="college-header">
                                    <div class="college-number">1</div>
                                    <h4 class="college-title">College #1</h4>
                                    <button type="button" class="remove-college" data-id="0">
                                        <i class="icon-trash-2"></i>
                                        Remove
                                    </button>
                                </div>

                                <div class="college-fields">
                                    <div class="field-group">
                                        <label class="field-label">
                                            College Name
                                            <span class="required-asterisk">*</span>
                                        </label>
                                        <input class="field-input" type="text" placeholder="Enter college name"
                                            name="colleges[0][name]" tabindex="0" value="{{ old('colleges.0.name') }}"
                                            aria-required="true" required>
                                        @error('colleges.0.name')
                                            <span class="error-message">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <div class="field-group">
                                        <label class="field-label">
                                            College Code
                                            <span class="required-asterisk">*</span>
                                        </label>
                                        <input class="field-input" type="text" placeholder="Enter college code"
                                            name="colleges[0][code]" tabindex="0" value="{{ old('colleges.0.code') }}"
                                            aria-required="true" required>
                                        @error('colleges.0.code')
                                            <span class="error-message">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="button" id="add-college" class="add-college-btn">
                                <i class="icon-plus"></i>
                                Add Another College
                            </button>

                            <button class="tf-button w208" type="submit">
                                <i class="icon-save"></i>
                                Save All Colleges
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endsection

    @push('scripts')
    @vite('resources/js/pages/admin/colleges/create.js')
    @endpush
