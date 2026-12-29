@props(['id' => null])

<div id="total-price" class="booking-total">
    <strong>Total Price:</strong>
    <span class="total-price-value" @if ($id) id="{{ $id }}" @endif>₱ 0.00</span>
    {{ $slot }}
</div>
