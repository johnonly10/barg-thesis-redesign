@extends('layouts.admin')

@section('content')
    @vite('resources/css/pages/admin/profile/show.css')

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Profile" :crumbs="['Profile' => null]" />

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="wg-box">
                <div class="row">
                    <div class="col-md-6">
                        <form>
                            <div class="form-group">
                                <label for="name" class="form-label">Name</label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror"
                                    id="name" name="name" value="{{ $user->name }}" readonly>
                                @error('name')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror"
                                    id="email" name="email" value="{{ $user->email }}" readonly>
                                @error('email')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                        </form>
                        <form action="{{ route('admin.phone.update') }}" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="form-group">
                                <label for="phone_number" class="form-label">Phone Number</label>
                                <div class="input-group">
                                    <span class="input-group-text">+63</span>
                                    <input type="tel" class="form-control @error('phone_number') is-invalid @enderror"
                                        id="phone_number" name="phone_number"
                                        value="{{ old('phone_number', ltrim($user->phone_number, '+63')) }}"
                                        placeholder="9XXXXXXXXX" pattern="^9\d{9}$" maxlength="10" inputmode="numeric"
                                        required>
                                </div>
                                @error('phone_number')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">
                                    Save
                                </button>
                            </div>

                        </form>


                        <form action="{{ route('admin.profile.update') }}" method="POST">
                            @csrf
                            @method('PUT')
                            <hr class="my-4">

                            <div class="form-group">
                                <label for="position_id" class="form-label">Position</label>
                                <select class=" @error('position_id') is-invalid @enderror" id="position_id"
                                    name="position_id" required>
                                    <option value="">Select Position</option>
                                    @foreach ($positions as $position)
                                        <option value="{{ $position->id }}"
                                            {{ old('position_id', auth()->user()->position_id) == $position->id ? 'selected' : '' }}>
                                            {{ $position->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('position_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <h5 class="mb-5">Change Password</h5>
                            <p class="text-muted mb-5">Leave password fields empty if you don't want to change your
                                password.</p>

                            <div class="form-group mt-5">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" class="form-control @error('current_password') is-invalid @enderror"
                                    id="current_password" name="current_password"
                                    placeholder="Enter current password to change">
                                @error('current_password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="password" class="form-label">New Password</label>
                                <input type="password" class="form-control @error('password') is-invalid @enderror"
                                    id="password" name="password" placeholder="Enter new password">
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="password_confirmation" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="password_confirmation"
                                    name="password_confirmation" placeholder="Confirm new password">
                            </div>

                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">
                                    Update Profile
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="col-md-6">
                        <div class="text-center">
                            <h4 class="mb-4">Profile Image</h4>

                            <div class="profile-image-container mb-4">
                                <img id="profile-image" src="{{ $user->profile_image_url }}" alt="Profile Image"
                                    class="rounded-circle profile-image"
                                    style="width: 200px; height: 200px; object-fit: cover; border: 1px solid var(--color-border-strong); cursor: pointer;">

                                <div class="image-overlay"
                                    style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); opacity: 0; transition: opacity 0.3s;     background: linear-gradient(to bottom, rgba(255,255,255,0), rgba(0,0,0,0.5));">
                                    <i class="fas fa-camera" style="font-size: 2rem; color: white;"></i>
                                </div>
                            </div>

                            <form id="profile-image-form" enctype="multipart/form-data" style="display: none;">
                                @csrf
                                <input type="file" id="profile_image" name="profile_image" accept="image/*"
                                    style="display: none;">
                            </form>

                            <div class="mt-3">
                                <button type="button" class="btn btn-outline-primary"
                                    onclick="document.getElementById('profile_image').click();">
                                    <i class="fas fa-upload"></i> Change Profile Image
                                </button>
                            </div>

                            <div id="image-upload-status" class="mt-3" style="display: none;">
                                <div class="alert alert-info">
                                    <i class="fas fa-spinner fa-spin"></i> Uploading image...
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @pageData([
        'csrfToken' => csrf_token(),
        'adminProfileUpdateImageUrl' => route('admin.profile.update-image'),
    ])
    @vite('resources/js/pages/admin/profile/show.js')
@endsection
