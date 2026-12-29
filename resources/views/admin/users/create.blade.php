@extends('layouts.admin')
@section('content')
    <!-- main-content-wrap -->
    <div class="main-content-inner">
        <!-- main-content-wrap -->
        <div class="main-content-wrap">
            <x-admin.page-header title="Add User" :crumbs="['Users' => route('admin.users'), 'Add User' => null]" />

            <!-- User Type Selection -->
            <div class="wg-box mb-4" id="user-type-selection">
                <div class="body-title mb-20 text-center">Select User Type</div>
                <div class="flex items-center justify-center gap20 flex-wrap">
                    <button type="button" class="tf-button w208" id="select-user" data-type="user">
                        <i class="icon-user"></i>
                        Add User
                    </button>
                    <button type="button" class="tf-button style-2 w208" id="select-admin" data-type="admin">
                        <i class="icon-settings"></i>
                        Add Admin
                    </button>
                </div>
            </div>

            <!-- User Form -->
            <form class="form-add-user" method="POST" enctype="multipart/form-data"
                action="{{ route('admin.users.store') }}" id="user-form" style="display: none;">
                @csrf
                <input type="hidden" name="form_type" value="user">

                <div class="wg-box">
                    <div class="body-title mb-20 text-center">
                        <i class="icon-user"></i> Add New User
                    </div>

                    <fieldset class="name">
                        <div class="body-title mb-10">Name <span class="tf-color-1">*</span></div>
                        <input class="mb-10" type="text" placeholder="Enter user name" name="name" required>
                    </fieldset>
                    @error('name')
                        <span class="alert alert-danger text-center">{{ $message }}</span>
                    @enderror

                    <fieldset class="email">
                        <div class="body-title mb-10">Email <span class="tf-color-1">*</span></div>
                        <input class="mb-10" type="email" placeholder="Enter user email" name="email" required>
                    </fieldset>
                    @error('email')
                        <span class="alert alert-danger text-center">{{ $message }}</span>
                    @enderror

                    <fieldset class="role">
                        <div class="body-title mb-10">Role <span class="tf-color-1">*</span></div>
                        <div class="select">
                            <select name="role" id="roleSelect" required>
                                <option value="student">Student</option>
                                <option value="employee">Employee</option>
                                <option value="non-employee">Non-Employee</option>
                            </select>
                        </div>
                    </fieldset>
                    @error('role')
                        <span class="alert alert-danger text-center">{{ $message }}</span>
                    @enderror

                    <fieldset class="position" id="positionFieldset" style="display: none;">
                        <div class="body-title mb-10">Position <span class="tf-color-1">*</span></div>
                        <input class="mb-10" type="text" placeholder="Enter position" name="position"
                            id="positionInput" list="positionOptions">
                        <datalist id="positionOptions">
                            @foreach ($positions as $position)
                                <option value="{{ $position->name }}"></option>
                            @endforeach
                        </datalist>
                    </fieldset>
                    @error('position')
                        <span class="alert alert-danger text-center">{{ $message }}</span>
                    @enderror

                    <!-- Year Level -->
                    <fieldset class="year_level" id="yearLevelFieldset">
                        <div class="body-title mb-10">Year Level</div>
                        <div class="select">
                            <select name="year_level" id="yearLevel">
                                <option value="" disabled selected>Select Year Level</option>
                                @foreach (['1st Year', '2nd Year', '3rd Year', '4th Year', '5th Year'] as $year)
                                    <option value="{{ $year }}">{{ $year }}</option>
                                @endforeach
                            </select>
                        </div>
                    </fieldset>
                    @error('year_level')
                        <span class="alert alert-danger text-center">{{ $message }}</span>
                    @enderror

                    <!-- Colleges -->
                    <fieldset class="college" id="collegeFieldset">
                        <div class="body-title mb-10">College</div>
                        <div class="select">
                            <select name="college_id" id="college_id">
                                <option value="" disabled selected>Select College</option>
                                @foreach ($colleges as $college)
                                    <option value="{{ $college->id }}">{{ $college->code }} - {{ $college->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </fieldset>
                    @error('college_id')
                        <span class="alert alert-danger text-center">{{ $message }}</span>
                    @enderror

                    <!-- Course -->
                    <fieldset class="course" id="courseFieldset">
                        <div class="body-title mb-10">Course</div>
                        <div class="select">
                            <select name="course_id" id="course_id">
                                <option value="" disabled selected>Select Course</option>
                                @foreach ($courses as $course)
                                    <option value="{{ $course->id }}" data-college="{{ $course->college_id }}">
                                        {{ $course->code }} - {{ $course->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </fieldset>
                    @error('course_id')
                        <span class="alert alert-danger text-center">{{ $message }}</span>
                    @enderror

                    <fieldset class="phone_number">
                        <div class="body-title mb-10">Phone Number</div>
                        <div class="input-group">
                            <span class="input-group-text">+63</span>
                            <input type="tel" class="form-control" id="phoneNumber" name="phone_number"
                                placeholder="Phone Number" pattern="^9\d{9}$" maxlength="10">
                        </div>
                    </fieldset>
                    @error('phone_number')
                        <span class="alert alert-danger text-center">{{ $message }}</span>
                    @enderror

                    <div class="bot">
                        <button type="button" class="tf-button style-3 w208" id="back-to-selection-user">
                            <i class="icon-arrow-left"></i>
                            Back
                        </button>
                        <button class="tf-button w208" type="submit">
                            <i class="icon-save"></i>
                            Save User
                        </button>
                    </div>
                </div>
            </form>

            <!-- Admin Form -->
            <form class="form-add-admin" method="POST" enctype="multipart/form-data"
                action="{{ route('admin.users.store') }}" id="admin-form" style="display: none;">
                @csrf
                <input type="hidden" name="form_type" value="admin">
                <input type="hidden" name="role" value="employee">
                <input type="hidden" name="password" value="cvsu-barg-password">

                <div class="wg-box">
                    <div class="body-title mb-20 text-center">
                        <i class="icon-settings"></i> Add New Admin
                    </div>

                    <fieldset class="name">
                        <div class="body-title mb-10">Name <span class="tf-color-1">*</span></div>
                        <input class="mb-10" type="text" placeholder="Enter admin name" name="name" required>
                    </fieldset>
                    @error('name')
                        <span class="alert alert-danger text-center">{{ $message }}</span>
                    @enderror

                    <fieldset class="sex">
                        <div class="body-title mb-10">Sex <span class="tf-color-1">*</span></div>
                        <div class="d-flex gap-20 align-items-center">
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="sex" id="sexMale"
                                    value="male" {{ old('sex') == 'male' ? 'checked' : '' }}>
                                <label class="form-check-label" for="sexMale">Male</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="sex" id="sexFemale"
                                    value="female" {{ old('sex') == 'female' ? 'checked' : '' }}>
                                <label class="form-check-label" for="sexFemale">Female</label>
                            </div>
                        </div>
                        @error('sex')
                            <div class="text-danger mt-1">{{ $message }}</div>
                        @enderror
                    </fieldset>

                    <fieldset class="email">
                        <div class="body-title mb-10">Email <span class="tf-color-1">*</span></div>
                        <input class="mb-10" type="email" placeholder="Enter admin email" name="email" required>
                    </fieldset>
                    @error('email')
                        <span class="alert alert-danger text-center">{{ $message }}</span>
                    @enderror

                    <fieldset class="password">
                        <div class="body-title mb-10">Default Password</div>
                        <div class="password-display-wrapper">
                            <input class="mb-10" type="text" value="cvsu-barg-password" readonly
                                style="background-color: #f8f9fa; cursor: not-allowed;">
                            <small class="text-muted">This is the default password for new admins</small>
                        </div>
                    </fieldset>

                    <fieldset class="phone_number">
                        <div class="body-title mb-10">Phone Number</div>
                        <div class="input-group">
                            <span class="input-group-text">+63</span>
                            <input type="tel" class="form-control" id="adminPhoneNumber" name="phone_number"
                                placeholder="Phone Number" pattern="^9\d{9}$" maxlength="10">
                        </div>
                    </fieldset>
                    @error('phone_number')
                        <span class="alert alert-danger text-center">{{ $message }}</span>
                    @enderror

                    <fieldset class="position">
                        <div class="body-title mb-10">Position <span class="tf-color-1">*</span></div>
                        <input class="mb-10" type="text" placeholder="Enter admin position" name="position"
                            list="positionOptions" required>
                    </fieldset>
                    @error('position')
                        <span class="alert alert-danger text-center">{{ $message }}</span>
                    @enderror


                    <div class="bot">
                        <button type="button" class="tf-button style-3 w208" id="back-to-selection-admin">
                            <i class="icon-arrow-left"></i>
                            Back
                        </button>
                        <button class="tf-button w208" type="submit">
                            <i class="icon-save"></i>
                            Save Admin
                        </button>
                    </div>
                </div>
            </form>
        </div>
        <!-- /main-content-wrap -->
    </div>
    <!-- /main-content-wrap -->

    @vite('resources/css/pages/admin/users/create.css')
@endsection

@push('scripts')
    @vite('resources/js/pages/admin/users/create.js')
@endpush
