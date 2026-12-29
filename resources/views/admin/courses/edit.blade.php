@extends('layouts.admin')
@section('content')
    @vite('resources/css/pages/admin/partials/entry-cards.css')

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Edit Course" :crumbs="['Courses' => route('admin.courses.index'), 'Edit Course' => null]" />

            <div class="form-container">
                <form id="courseForm" action="{{ route('admin.courses.update', $course->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div id="colleges-container" class="colleges-container">
                        <div class="college-card" id="college-0">
                            <div class="college-header">
                                <div class="college-number">1</div>
                                <h4 class="college-title">Edit Course Information</h4>
                            </div>

                            <div class="college-fields">
                                <div class="field-group">
                                    <label class="field-label">
                                        Course Name
                                        <span class="required-asterisk">*</span>
                                    </label>
                                    <input class="field-input @error('name') error @enderror" type="text"
                                        placeholder="Enter course name" name="name"
                                        value="{{ old('name', $course->name) }}" aria-required="true" required
                                        maxlength="255">
                                    @error('name')
                                        <span class="error-message">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="field-group">
                                    <label class="field-label">
                                        Course Code
                                        <span class="required-asterisk">*</span>
                                    </label>
                                    <input class="field-input @error('code') error @enderror" type="text"
                                        placeholder="Enter course code" name="code"
                                        value="{{ old('code', $course->code) }}" aria-required="true" required
                                        maxlength="50">
                                    @error('code')
                                        <span class="error-message">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="field-group" style="grid-column: 1 / -1;">
                                    <label class="field-label">
                                        College
                                        <span class="required-asterisk">*</span>
                                    </label>
                                    <select class="field-select @error('college_id') error @enderror" name="college_id"
                                        aria-required="true" required>
                                        <option value="">Select College</option>
                                        @foreach ($colleges as $collegeOption)
                                            <option value="{{ $collegeOption->id }}"
                                                {{ old('college_id', $course->college_id) == $collegeOption->id ? 'selected' : '' }}>
                                                {{ $collegeOption->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('college_id')
                                        <span class="error-message">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="{{ route('admin.courses.index') }}" class="tf-button style-2">
                            <i class="icon-x"></i>
                            Cancel
                        </a>

                        <button type="submit" class="tf-button">
                            <i class="icon-save"></i> Update Course
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
