{{-- Booking form of a "both" facility without rooms: shared by capacity, or the whole place. --}}
@php
    $userSex = auth()->user()->sex;
    $availableRoom = $facility->facilityAttributes->first(
        fn ($attribute) => $attribute->whole_capacity > 0 && in_array($attribute->sex_restriction, [null, $userSex], true),
    );
    $hasIndividualPrice = $facility->prices->contains('price_type', 'individual');
    $hasWholePrice = $facility->prices->contains('price_type', 'whole');
    $canShare = $availableRoom && $hasIndividualPrice;
    $capacity = $facility->facilityAttributes->first();
    $dayPrice = $facility->prices->firstWhere('is_based_on_days', true);
    $legend = ['danger' => 'Fully Booked', 'success' => 'Available', 'warning' => 'Some Reserve the facility', 'secondary' => 'Unavailable'];
@endphp

<x-booking.type :shared="$canShare" :whole="!$canShare && $hasWholePrice" :can-share="$canShare" :can-book-whole="$hasWholePrice" />

<div id="shared-section" @style(['display: none' => !$canShare])>
    @if ($canShare)
        <x-booking.capacity :value="$capacity->whole_capacity" />
        <input type="hidden" name="shared_facility_name" value="{{ $facility->name }}">
        <input type="hidden" name="shared_facility_capacity" value="{{ $availableRoom->whole_capacity }}">

        <x-booking.shared-dates :facility="$facility" modal="shared-" error-id="shared-error-message" :legend="$legend" />

        @if ($facility->prices->contains('is_there_a_quantity', true))
            <x-booking.client-types modal-id="priceQuantityModal" display-id="selected-client-types-display"
                :prices="$facility->prices->where('price_type', 'individual')->where('is_there_a_quantity', true)"
                :capacity="$capacity->whole_capacity" handler="validateQuantityInput(this)" save="updateTotalPrice()" />
        @endif

        <x-booking.addons :facility="$facility" section="shared" script="resources/js/pages/user/facilities/partials/sectioned-addons.js" />
    @endif
</div>

<div id="whole-section" @style(['display: none' => $canShare || !$hasWholePrice])>
    @if ($hasWholePrice)
        <input type="hidden" name="facility_attribute_id" value="{{ $capacity?->id }}">
        <x-booking.capacity :value="$capacity->whole_capacity" />

        @if (!$dayPrice)
            <x-booking.dates name="whole_" modal="whole-" display="whole-" error-id="whole-error-message" :legend="$legend" />
        @elseif ($dayPrice->date_from && $dayPrice->date_to)
            <x-booking.dates :price="$dayPrice" />
        @endif

        <x-booking.price-select id="whole_client_type" :prices="$facility->prices->where('price_type', 'whole')"
            handler="updateWholeTotalPrice()" />

        <x-booking.addons :facility="$facility" section="whole" script="resources/js/pages/user/facilities/partials/sectioned-addons.js" />
    @endif
</div>

<x-booking.total id="computed-total">
    <input type="hidden" name="total_price" id="total_price_input" value="0">
    <input type="hidden" name="whole_total_price" id="whole_total_price_input" value="0">
</x-booking.total>

@push('scripts')
    @pageData([
        'facility' => $facility,
        'availabilities' => $facility->availabilities,
        'facilityAttributes' => $facility->facilityAttributes,
        'wholeAttr' => $capacity,
        'authUserType' => auth()->user()->utype,
    ])
    @vite('resources/js/pages/user/facilities/partials/building.js')
@endpush
