@extends('layouts.customer', [
    'title' => last($breadcrumbs)['label'],
    'text' => 'Choose a PNG or JPG picture of up to 2 MB',
])

@section('account')
    <div class="wg-box">
        <form action="{{ route('user.profile.image.update') }}" method="POST" enctype="multipart/form-data"
            id="profileImageForm" class="image-form">
            @csrf
            @method('PUT')

            <x-avatar :user="$user" id="preview-img" width="180" height="180" class="rounded-circle" />

            <label class="image-form__drop" for="myFile">
                <i class="fas fa-cloud-upload-alt" aria-hidden="true"></i>
                <span>Upload your image here, <strong>click to browse</strong></span>
                <input type="file" id="myFile" name="profile_image" accept="image/png,image/jpeg" required>
            </label>
            @error('profile_image')
                <p class="error-message" role="alert">{{ $message }}</p>
            @enderror

            <button type="submit" class="btn btn-primary" id="submitBtn">Update Profile Image</button>
        </form>

        @if ($user->profile_image)
            <form action="{{ route('user.profile.image.delete') }}" method="POST" class="image-form"
                onsubmit="return confirm('Are you sure you want to delete your profile image?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger">Delete Image</button>
            </form>
        @endif
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/user/profile/edit-image.js')
@endpush
