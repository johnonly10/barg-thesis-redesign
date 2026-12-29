{{-- Room of a booking; the scripts copy its name and capacity to the hidden fields. --}}
@props(['id', 'rooms', 'nameField', 'capacityField', 'nameId', 'capacityId'])

<x-booking.section icon="fa-door-open" title="Select Room">
    <select name="{{ $id }}" id="{{ $id }}" class="form-select" aria-label="Room" required>
        <option value="">Select a Room</option>
        @foreach ($rooms as $room)
            <option value="{{ $room->id }}" data-capacity="{{ $room->capacity }}" data-room-name="{{ $room->room_name }}">
                {{ $room->room_name }} (Capacity: {{ $room->capacity }} person(s)){{ match ($room->sex_restriction) {
                    null, '' => '',
                    'all' => ' - All Sex',
                    default => ' - ' . ucfirst($room->sex_restriction) . ' only',
                } }}
            </option>
        @endforeach
    </select>
    <input type="hidden" id="{{ $nameId }}" name="{{ $nameField }}" value="">
    <input type="hidden" id="{{ $capacityId }}" name="{{ $capacityField }}" value="">
</x-booking.section>
