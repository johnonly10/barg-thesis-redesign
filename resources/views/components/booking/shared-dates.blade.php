{{-- Dates of a shared booking: the fixed period of a price and/or the calendar, depending on the prices. --}}
@props(['facility', 'modal' => '', 'errorId' => null, 'legend' => []])

@php
    [$withQuantity, $plain] = $facility->prices->partition(fn ($price) => $price->is_there_a_quantity);
    $plain = $plain->where('price_type', 'individual');
    $isDated = fn ($price) => $price->is_based_on_days && ($price->date_from || $price->date_to);
    $kinds = collect([$withQuantity, $plain])->filter->isNotEmpty();
    $dated = $kinds->map->first($isDated)->filter()->first();
@endphp

@if ($dated)
    <x-booking.dates :price="$dated" />
@endif
@if ($kinds->contains(fn ($prices) => !$prices->first($isDated)))
    <x-booking.dates :modal="$modal" display="shared-" :error-id="$errorId" :legend="$legend" />
@endif
