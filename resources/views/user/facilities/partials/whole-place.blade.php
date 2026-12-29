{{-- Booking form of a facility that is only booked as a whole. --}}
@php
    $user = auth()->user();
    $dayPrice = $facility->prices->firstWhere('is_based_on_days', true);
@endphp

<input type="hidden" name="facility_attribute_id" value="{{ $wholeAttr?->id }}"
    data-has-day-based-pricing="{{ $dayPrice ? 'true' : 'false' }}">

@if ($facility->prices->isEmpty())
    <div class="alert alert-warning" role="alert">No prices available for this facility.</div>
@endif

<x-booking.capacity :value="$wholeAttr->whole_capacity" />

@if (!$dayPrice)
    <x-booking.dates error-id="error-message" :legend="['danger' => 'Fully Booked', 'secondary' => 'Unavailable']">
        <x-slot:calendar data-user-type="{{ $user->utype }}" data-user-role="{{ $user->role ?? 'student' }}"
            data-availabilities="{{ json_encode($facility->availabilities) }}" data-facility-capacity="{{ $wholeAttr->whole_capacity }}"
            data-tomorrow-formatted="{{ now()->addDay()->format('Y-m-d') }}"></x-slot>
    </x-booking.dates>
@elseif ($dayPrice->date_from && $dayPrice->date_to)
    <x-booking.dates :price="$dayPrice" fields="id" />
@endif

<x-booking.section icon="fa-clock" title="Time Selection">
    <div class="form-grid" id="time-slot-container">
        <div>
            <label for="time_start" class="form-label">Start Time</label>
            <select id="time_start" name="time_start" class="form-select" data-user-type="{{ $user->utype }}"
                data-user-role="{{ $user->role ?? 'student' }}"></select>
        </div>
        <div>
            <label for="time_end" class="form-label">End Time</label>
            <select id="time_end" name="time_end" class="form-select" disabled></select>
        </div>
    </div>
</x-booking.section>

<x-booking.price-select id="client_type" :prices="$facility->prices" />

<x-booking.addons :facility="$facility" :attribute-id="$wholeAttr?->id" always
    script="resources/js/pages/user/facilities/partials/whole-place-addons.js" />

<x-booking.total>
    <input type="hidden" name="total_price" id="total_price_input" value="0">
</x-booking.total>

@push('scripts')
    @vite('resources/js/pages/user/facilities/partials/whole-place.js')
@endpush
