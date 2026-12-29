@extends('layouts.customer', [
    'title' => last($breadcrumbs)['label'],
    'text' => 'Manage and protect your account',
])

@section('account')
    <div class="wg-box">
        <div class="profile-summary">
            <x-avatar :user="$user" width="96" height="96" class="rounded-circle" />
            <div>
                <h2>{{ $user->name }}</h2>
                <p>{{ $user->email }}</p>
                <div class="action-buttons">
                    <a href="{{ route('user.profile.image.edit') }}" class="btn btn-secondary btn-sm">
                        <i class="fas fa-edit" aria-hidden="true"></i> Edit Profile Image
                    </a>
                    @if ($user->profile_image)
                        <form action="{{ route('user.profile.image.delete') }}" method="POST"
                            onsubmit="return confirm('Are you sure you want to delete your profile image?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="fas fa-trash" aria-hidden="true"></i> Delete Profile Image
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        @php
            $details = [
                'Phone' => $user->phone_number ? '+63 ' . $user->phone_number : null,
                'Sex' => ucfirst($user->sex ?? ''),
                'Role' => ucfirst($user->role ?? ''),
            ] + match ($user->role) {
                'student' => [
                    'Year Level' => $user->year_level,
                    'College' => $user->college?->name,
                    'Course' => $user->course?->name,
                ],
                'employee' => ['Position' => $user->position?->name],
                default => [],
            };
        @endphp

        <dl class="detail-list">
            @foreach ($details as $label => $value)
                <div><dt>{{ $label }}</dt><dd>{{ $value ?: 'Not provided' }}</dd></div>
            @endforeach
        </dl>

        <div class="alert alert-warning mb-0">
            <div><strong>Note:</strong> Update your academic details if there are any changes.</div>
        </div>

        <div class="form-actions">
            <a href="{{ route('password.request') }}" class="btn btn-secondary">
                <i class="fas fa-lock" aria-hidden="true"></i> Change Password
            </a>
            <a href="{{ route('user.profile.edit', ['id' => $user->id]) }}" class="btn btn-primary">Edit Profile</a>
        </div>
    </div>
@endsection

@if (session('incomplete_profile') || session('message'))
    @push('scripts')
        @pageData([
            'flashMessage' => session('message') ?? session('error'),
            'editUrl' => route('user.profile.edit', ['id' => $user->id]),
        ])
        @vite('resources/js/pages/user/profile/show.js')
    @endpush
@endif
