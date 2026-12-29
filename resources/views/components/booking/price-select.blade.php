{{-- Client type of a booking. The value is the price itself, as the quote expects. --}}
@props(['id', 'prices', 'handler' => null])

<x-booking.section icon="fa-user-tag" title="Client Type">
    <select id="{{ $id }}" name="{{ $id }}" class="form-select" aria-label="Client type"
        @if ($handler) onchange="{{ $handler }}" @endif>
        <option value="" disabled selected>Select a client type</option>
        @foreach ($prices as $price)
            <option value="{{ $price->value }}" data-name="{{ $price->name }}"
                data-discount="{{ $price->is_this_a_discount ? '1' : '0' }}">
                {{ $price->name }} (₱{{ number_format($price->value, 2) }})
            </option>
        @endforeach
    </select>
    <x-booking.discount-note />
</x-booking.section>
