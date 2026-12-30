{{-- Booking form of a facility that is booked per room. --}}
@php
    $user = auth()->user();
    $rooms = $facility->facilityAttributes->filter(
        fn ($room) => $user->utype === 'ADM' || in_array($room->sex_restriction, [null, $user->sex], true),
    );
    $isBasedOnDays = $facility->prices->contains('is_based_on_days', true);
    [$quantityPrices, $prices] = $facility->prices->partition(fn ($price) => $price->is_there_a_quantity);
    $isDated = fn ($price) => $price->is_based_on_days && ($price->date_from || $price->date_to);
    $datedPrice = $quantityPrices->first($isDated) ?? $prices->first($isDated);
    // A person stays for the whole period, so the fullest day of it counts.
    $periodStart = max(today()->toDateString(), $datedPrice?->date_from?->toDateString() ?? '');
    $periodEnd = $datedPrice?->date_to?->toDateString() ?? '9999-12-31';
    $remaining = fn ($room) => $room->availabilities->where('date_to', '>=', $periodStart)->where('date_from', '<=', $periodEnd)->min('remaining_capacity') ?? $room->capacity;
    $assignedRoom = $isBasedOnDays ? $rooms->first(fn ($room) => $remaining($room) > 0) : null;
@endphp

@if ($assignedRoom)
    <x-booking.section icon="fa-door-open" title="Assigned Room">
        <x-booking.capacity icon="fa-door-open" :label="$assignedRoom->room_name" :sex="$assignedRoom->sex_restriction"
            :value="$remaining($assignedRoom) . ' person(s)'" />
        <input type="hidden" name="facility_attribute_id" value="{{ $assignedRoom->id }}">
        <input type="hidden" name="room_name" value="{{ $assignedRoom->room_name }}">
        <input type="hidden" name="room_capacity" value="{{ $remaining($assignedRoom) }}">
    </x-booking.section>
@elseif (!$isBasedOnDays && $rooms->isNotEmpty())
    <x-booking.section icon="fa-door-open" title="Select Room">
        <select name="facility_attribute_id" id="room_selection" class="form-select" aria-label="Room">
            <option value="">Select a Room</option>
            @foreach ($rooms as $room)
                <option value="{{ $room->id }}" data-room-name="{{ $room->room_name }}" data-capacity="{{ $room->capacity }}"
                    data-sex-restriction="{{ $room->sex_restriction }}">{{ $room->room_name }}</option>
            @endforeach
        </select>
        <div id="selected-room-info" style="display: none">
            <div class="capacity-card">
                <i class="fa fa-door-open" aria-hidden="true"></i>
                <span id="selected-room-name"></span>
                <span id="selected-sex-badge" class="badge bg-info" style="display: none">
                    <i id="selected-sex-icon"></i> <span id="selected-sex-text"></span> Only
                </span>
                <strong id="selected-capacity" class="capacity-value"></strong>
            </div>
        </div>
        <input type="hidden" name="room_name" id="hidden_room_name" value="">
        <input type="hidden" name="room_capacity" id="hidden_room_capacity" value="">
    </x-booking.section>
@else
    <div class="alert alert-warning" role="alert">
        {{ $isBasedOnDays ? 'No rooms with available capacity at the moment.' : 'No rooms available for your profile.' }}
    </div>
@endif

@if ($facility->prices->isNotEmpty())
    <x-booking.dates :price="$datedPrice" fields="plain" />
@endif

@if ($quantityPrices->isNotEmpty())
    <x-booking.section icon="fa-calculator" title="Quantity Selection">
        @foreach ($quantityPrices as $price)
            <x-booking.quantity-price :price="$price" handler="updateTotalPrice()" />
        @endforeach
    </x-booking.section>
@endif

@if ($prices->isNotEmpty())
    <x-booking.section icon="fa-tags" title="Price Options">
        <select name="price_id" id="price_id" class="form-select" aria-label="Price" onchange="updateTotalPrice()">
            <option value="">Select Price</option>
            @foreach ($prices as $price)
                <option value="{{ $price->id }}" data-value="{{ $price->value }}">{{ $price->name }} - ₱{{ number_format($price->value, 2) }}</option>
            @endforeach
        </select>
        <input type="hidden" id="selected_price_value" name="selected_price" value="">
    </x-booking.section>
@endif

<x-booking.addons :facility="$facility" script="resources/js/pages/user/facilities/partials/individual-addons.js" />

<x-booking.total id="computed-total">
    <input type="hidden" id="total_price_input" name="total_price" value="0">
</x-booking.total>

@push('scripts')
    @pageData([
        'availabilities' => $facility->availabilities,
        'facilityAttributes' => $facility->facilityAttributes,
        'isBasedOnDays' => $isBasedOnDays,
        'userType' => $user->utype,
        'datedPriceScenario' => (bool) $datedPrice,
    ])
    @vite('resources/js/pages/user/facilities/partials/individual.js')
@endpush
