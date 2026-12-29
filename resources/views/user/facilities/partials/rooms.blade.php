{{-- Booking form of a "both" facility with rooms: a shared room, or a whole one. --}}
@php
    $user = auth()->user();
    $rooms = $facility->facilityAttributes->filter(
        fn ($room) => $user->utype === 'ADM' || in_array($room->sex_restriction, [null, '', 'all', $user->sex], true),
    );
    $bookable = $rooms->filter(fn ($room) => $room->capacity > 0);
    $individualPrices = $facility->prices->where('price_type', 'individual');
    $wholePrices = $facility->prices->where('price_type', 'whole');
    $canShare = $bookable->isNotEmpty() && $individualPrices->isNotEmpty();
    $datedWholePrice = $wholePrices->first(fn ($price) => $price->is_based_on_days && ($price->date_from || $price->date_to));
    $legend = ['danger' => 'Fully Booked', 'success' => 'Available', 'warning' => 'Some Reserve the facility', 'secondary' => 'Unavailable'];
    $addonScript = 'resources/js/pages/user/facilities/partials/sectioned-addons.js';
@endphp

<x-booking.type :shared="$canShare" :whole="!$canShare && $wholePrices->isNotEmpty()" />

<div id="shared-section" @style(['display: none' => !$canShare])>
    @if ($canShare)
        @if ($individualPrices->contains('is_based_on_days', true))
            @php($assignedRoom = $bookable->first())
            <x-booking.section icon="fa-door-open" title="Assigned Room">
                <x-booking.capacity icon="fa-door-open" :label="$assignedRoom->room_name" :sex="$assignedRoom->sex_restriction"
                    :value="$assignedRoom->capacity . ' person(s)'" />
                <input type="hidden" name="shared_room_name" value="{{ $assignedRoom->room_name }}">
                <input type="hidden" name="shared_room_capacity" value="{{ $assignedRoom->capacity }}">
            </x-booking.section>
        @else
            <x-booking.room-select id="shared_selected_room" :rooms="$bookable" name-field="shared_room_name"
                capacity-field="shared_room_capacity" name-id="shared_selected_room_name" capacity-id="shared_selected_room_capacity" />
        @endif

        <x-booking.shared-dates :facility="$facility" :legend="$legend" />

        @if ($facility->prices->contains('is_there_a_quantity', true))
            <x-booking.client-types modal-id="clientTypeModal" display-id="selected-client-types"
                :prices="$individualPrices->where('is_there_a_quantity', true)" handler="updateTotalPrice()"
                save="updateClientTypeDisplay()" />
        @endif
    @endif
    <x-booking.addons :facility="$facility" section="shared" :script="$addonScript" />
</div>

<div id="whole-section" @style(['display: none' => $canShare || $wholePrices->isEmpty()])>
    @if ($wholePrices->isNotEmpty())
        <x-booking.room-select id="selected_room" :rooms="$rooms" name-field="room_name" capacity-field="room_capacity"
            name-id="selected_room_name" capacity-id="selected_room_capacity" />

        <x-booking.dates :price="$datedWholePrice" name="whole_" modal="whole-"
            :legend="['danger' => 'Fully Booked', 'success' => 'Available', 'orange' => 'Occupied', 'secondary' => 'Unavailable']" />

        <x-booking.section icon="fa-tags" title="Price Options">
            <select name="whole_price_id" id="whole_price_id" class="form-select" aria-label="Price" onchange="updateTotalPrice()">
                <option value="">Select Price</option>
                @foreach ($wholePrices as $price)
                    <option value="{{ $price->id }}" data-value="{{ $price->value }}"
                        data-discount="{{ $price->is_this_a_discount ? '1' : '0' }}">
                        {{ $price->name }} - ₱{{ number_format($price->value, 2) }}
                    </option>
                @endforeach
            </select>
            <x-booking.discount-note />
            <input type="hidden" id="selected_whole_price_value" name="selected_whole_price" value="">
        </x-booking.section>
    @endif
    <x-booking.addons :facility="$facility" section="whole" :script="$addonScript" />
</div>

<x-booking.total id="computed-total" />

@push('scripts')
    @pageData([
        'userType' => $user->utype,
        'availabilities' => $facility->availabilities,
        'facilityAttributes' => $facility->facilityAttributes,
        'hasQuantityPrices' => $individualPrices->contains('is_there_a_quantity', true),
        'hasNonQuantityPrices' => $individualPrices->contains('is_there_a_quantity', false),
        'isBasedOnDays' => $individualPrices->first()?->is_based_on_days ?? false,
    ])
    @vite('resources/js/pages/user/facilities/partials/rooms.js')
@endpush
