{{-- Price that is booked for a number of persons. --}}
@props(['price', 'max' => null, 'handler'])

<div class="quantity-price">
    <input type="hidden" name="price_values[{{ $price->id }}]" value="{{ $price->value }}">
    <input type="hidden" name="price_names[{{ $price->id }}]" value="{{ $price->name }}">
    <input type="hidden" name="price_is_discount[{{ $price->id }}]" value="{{ $price->is_this_a_discount ? '1' : '0' }}"
        data-is-discount="{{ $price->is_this_a_discount ? '1' : '0' }}">

    <label for="internal_quantity-{{ $price->id }}">
        {{ $price->name }}
        <strong>₱{{ number_format($price->value, 2) }}</strong>
        @if ($price->is_this_a_discount)
            <small><i class="fas fa-info-circle" aria-hidden="true"></i> This requires a proof of id for verification</small>
        @endif
    </label>
    <input id="internal_quantity-{{ $price->id }}" type="number" inputmode="numeric" name="internal_quantity[{{ $price->id }}]"
        class="form-control quantity-input @error('internal_quantity.' . $price->id) is-invalid @enderror"
        value="{{ old('internal_quantity.' . $price->id) }}" min="0" step="1" @if ($max) max="{{ $max }}" @endif
        oninput="{{ $handler }}" data-price-id="{{ $price->id }}"
        data-is-discount="{{ $price->is_this_a_discount ? '1' : '0' }}" placeholder="0" aria-label="Number of persons, {{ $price->name }}">
    @error('internal_quantity.' . $price->id)
        <p class="error-message" role="alert">{{ $message }}</p>
    @enderror
</div>
