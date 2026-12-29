@extends('layouts.customer', [
    'title' => last($breadcrumbs)['label'],
    'text' => 'Edit your personal information',
])

@section('account')
    <form action="{{ route('user.profile.update') }}" method="POST" id="profileForm" class="wg-box">
        @csrf
        @method('PUT')

        <div class="form-grid">
            <x-form.input name="name" id="fullName" label="Full Name" :value="$user->name" disabled />
            <x-form.input name="email" type="email" label="Email" :value="$user->email" disabled />

            <div class="field-group">
                <label class="form-label" for="phoneNumber">Phone Number</label>
                <div class="input-group">
                    <span class="input-group-text">+63</span>
                    <input type="tel" class="form-control" id="phoneNumber" name="phone_number" inputmode="numeric"
                        placeholder="9XXXXXXXXX" value="{{ old('phone_number', $user->phone_number) }}"
                        pattern="^9\d{9}$" maxlength="10">
                </div>
                <p id="phoneError" class="error-message"></p>
                @error('phone_number')
                    <p class="error-message" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <x-form.select name="sex" label="Sex" :value="$user->sex" placeholder="Select Sex"
                :options="['male' => 'Male', 'female' => 'Female']" required />
            <x-form.select name="role" label="Role" :value="$user->role" placeholder="Select Role"
                :options="['student' => 'Student', 'employee' => 'Employee', 'non-employee' => 'Non-Employee']"
                :required="(bool) $user->role_change_allowed" :disabled="!$user->role_change_allowed" />
        </div>

        <div class="form-grid" data-role-fields="employee" hidden>
            <x-form.select name="position_id" label="Position" :value="$user->position_id" placeholder="Select Position"
                :options="$positions->pluck('name', 'id')" error-id="positionError" />
        </div>

        <div class="form-grid" data-role-fields="student" hidden>
            <x-form.select name="year_level" id="yearLevel" label="Year Level" :value="$user->year_level"
                placeholder="Select Year Level" error-id="yearLevelError"
                :options="array_combine(App\Models\User::YEAR_LEVELS, App\Models\User::YEAR_LEVELS)" />
            <x-form.select name="college_id" label="College" :value="$user->college_id" placeholder="Select College"
                :options="$colleges->pluck('name', 'id')" error-id="collegeError" />
            <x-form.select name="course_id" label="Course" :value="$user->course_id" placeholder="Select Course"
                :options="$courses->where('college_id', old('college_id', $user->college_id))->pluck('name', 'id')"
                error-id="courseError" />
        </div>

        <div class="form-actions">
            <a href="{{ route('user.profile') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary" id="updateProfileBtn" disabled>Update Profile</button>
        </div>
    </form>
@endsection

@push('scripts')
    @vite('resources/js/pages/user/profile/edit.js')
@endpush
