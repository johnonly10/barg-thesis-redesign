@props(['user'])

<img src="{{ $user->profile_image ? asset('storage/' . $user->profile_image) : asset('images/profile.jpg') }}"
    {{ $attributes->merge(['alt' => 'Profile image']) }}>
