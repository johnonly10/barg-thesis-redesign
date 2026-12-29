{{-- Titled step of a booking form. --}}
@props(['icon', 'title'])

<section {{ $attributes->class('booking-section') }}>
    <h3 class="booking-section__title"><i class="fa {{ $icon }}" aria-hidden="true"></i> {{ $title }}</h3>
    <div class="section-content">{{ $slot }}</div>
</section>
