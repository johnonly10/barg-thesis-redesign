@extends('layouts.admin')
@section('content')
    <!-- main-content-wrap -->
    <div class="main-content-inner">
        <!-- main-content-wrap -->
        <div class="main-content-wrap">
            <x-admin.page-header title="Edit User" :crumbs="['Users' => route('admin.users'), 'Edit User' => null]" />

            <!-- form-edit-user -->
            <form class="form-edit-user bg-white" method="POST" action="{{ route('admin.users.update', $user->id) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="id" value="{{ $user->id }}" />

                <div class="wg-box">
                    <fieldset class="mb-4">
                        <div class="body-title">Name</div>
                        <input class="mb-10" type="text" value="{{ $user->name }}" disabled>
                    </fieldset>

                    <fieldset class="mb-4">
                        <div class="body-title">Email</div>
                        <input class="mb-10" type="email" name="email" value="{{ $user->email }}" disabled>
                        @error('email')
                            <span class="text-red-600">{{ $message }}</span>
                        @enderror
                    </fieldset>

                    <fieldset class="phone_number">
                        <div class="body-title mb-10">Phone Number</div>
                        <div class="input-group">
                            <span class="input-group-text">+63</span>
                            <input type="tel" class="form-control" id="phoneNumber" name="phone_number"
                                placeholder="Phone Number" pattern="^9\d{9}$" maxlength="10"
                                value="{{ old('phone_number', $user->phone_number) }}">
                        </div>
                    </fieldset>
                    @error('phone_number')
                        <span class="alert alert-danger text-center">{{ $message }}</span>
                    @enderror

                    <!-- Position field - only show for employees/admins -->
                    @if ($user->role === 'employee' || $user->utype === 'ADM')
                        <fieldset class="mb-4">
                            <div class="body-title">Position <span class="tf-color-1">*</span></div>
                            <div class="select mb-10">
                                <select name="position_id" required>
                                    <option value="">Select position</option>
                                    @foreach ($positions as $position)
                                        <option value="{{ $position->id }}" @selected(old('position_id', $user->position_id) == $position->id)>
                                            {{ $position->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @error('position_id')
                                <span class="text-red-600">{{ $message }}</span>
                            @enderror
                        </fieldset>
                    @endif

                    <!-- Student-specific fields -->
                    @if ($user->role === 'student')
                        <fieldset class="mb-4">
                            <div class="body-title">Year Level</div>
                            <select class="" name="year_level">
                                <option value="" disabled>Select Year Level</option>
                                @foreach (['1st Year', '2nd Year', '3rd Year', '4th Year', '5th Year'] as $year)
                                    <option value="{{ $year }}"
                                        {{ old('year_level', $user->year_level) == $year ? 'selected' : '' }}>
                                        {{ $year }}
                                    </option>
                                @endforeach
                            </select>
                            @error('year_level')
                                <span class="text-red-600">{{ $message }}</span>
                            @enderror
                        </fieldset>

                        <fieldset class="mb-4">
                            <div class="body-title">College</div>
                            <select class="" name="college_id" id="collegeSelect">
                                <option value="" disabled>Select College</option>
                                @foreach ($colleges as $college)
                                    <option value="{{ $college->id }}"
                                        {{ old('college_id', $user->college_id) == $college->id ? 'selected' : '' }}>
                                        {{ $college->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('college_id')
                                <span class="text-red-600">{{ $message }}</span>
                            @enderror
                        </fieldset>

                        <fieldset class="mb-4">
                            <div class="body-title">Course</div>
                            <select name="course_id" id="courseSelect">
                                <option value="" disabled>Select Course</option>
                                @foreach ($courses as $course)
                                    <option value="{{ $course->id }}"
                                        {{ old('course_id', $user->course_id) == $course->id ? 'selected' : '' }}>
                                        {{ $course->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('course_id')
                                <span class="text-red-600">{{ $message }}</span>
                            @enderror
                        </fieldset>
                    @endif

                    <div class="cols gap-10">
                        <button type="submit" class="btn btn-primary btn-lg">Update User</button>
                    </div>
                </div>
            </form>
            <!-- /form-edit-user -->
        </div>
        <!-- /main-content-wrap -->
    </div>
    <!-- /main-content-wrap -->
@endsection

@push('scripts')
    @pageData([
        'oldCourse' => old('course', $user->course),
    ])
    @vite('resources/js/pages/admin/users/edit.js')
@endpush
