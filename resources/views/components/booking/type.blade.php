{{-- Choice between a shared booking and the whole place; the scripts show the matching section. --}}
@props(['shared', 'whole', 'canShare' => true, 'canBookWhole' => true])

<fieldset class="booking-type">
    <legend>Booking Type</legend>
    <label class="choice"><input type="radio" name="booking_type" id="shared" value="shared" @checked($shared) @disabled(!$canShare)> Shared</label>
    <label class="choice"><input type="radio" name="booking_type" id="whole_place" value="whole" @checked($whole) @disabled(!$canBookWhole)> Whole Place</label>
</fieldset>
