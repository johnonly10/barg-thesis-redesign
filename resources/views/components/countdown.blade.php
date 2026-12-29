{{-- Time left until a promotion really ends; behaviour in js/components/countdown.js. --}}
@props(['until'])

<span {{ $attributes->class('countdown') }} data-countdown="{{ $until->toIso8601String() }}">
    <span class="countdown__label">Ends {{ $until->timezone('Asia/Manila')->format('M j, g:i A') }}</span>
    <span class="countdown__time" data-countdown-time aria-hidden="true" hidden></span>
</span>
