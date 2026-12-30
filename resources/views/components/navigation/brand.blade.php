{{-- Logos of the university and the unit, with the way home. --}}
<a href="{{ route('home.index') }}" {{ $attributes->class('brand') }}>
    <img src="{{ asset('images/logo/cvsu-logo.png') }}" alt="" width="48" height="48">
    <img src="{{ asset('images/logo/BaRG-logo.png') }}" alt="" width="48" height="48">
    <span>CvSU BaRG</span>
</a>
