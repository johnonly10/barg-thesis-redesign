@extends('layouts.admin')
@section('content')
    @vite('resources/css/pages/admin/partials/entry-cards.css')

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Edit College" :crumbs="['Colleges' => route('admin.colleges.index'), 'Edit College' => null]" />

            <div class="form-container">
                <form id="collegeForm" action="{{ route('admin.colleges.update', $college->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div id="colleges-container" class="colleges-container">
                        <div class="college-card" id="college-0">
                            <div class="college-header">
                                <div class="college-number">1</div>
                                <h4 class="college-title">Edit College</h4>
                            </div>

                            <div class="college-fields">
                                <div class="field-group">
                                    <label class="field-label">
                                        College Name
                                        <span class="required-asterisk">*</span>
                                    </label>
                                    <input class="field-input @error('name') error @enderror" type="text"
                                        placeholder="Enter college name" name="name"
                                        value="{{ old('name', $college->name) }}" aria-required="true" required>
                                    @error('name')
                                        <span class="error-message">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="field-group">
                                    <label class="field-label">
                                        College Code
                                        <span class="required-asterisk">*</span>
                                    </label>
                                    <input class="field-input @error('code') error @enderror" type="text"
                                        placeholder="Enter college code" name="code"
                                        value="{{ old('code', $college->code) }}" aria-required="true" required>
                                    @error('code')
                                        <span class="error-message">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="{{ route('admin.colleges.index') }}" class="tf-button style-2">
                            <i class="icon-x"></i>
                            Cancel
                        </a>

                        <button class="tf-button w208" type="submit">
                            <i class="icon-save"></i>
                            Update College
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
