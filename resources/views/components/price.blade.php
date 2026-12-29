{{-- Price of a product. During a sale also the price before it and what is saved; both come from the database. --}}
@props(['product'])
@inject('promotions', 'App\Services\Shared\PromotionService')

@php
    ['regular' => $regular, 'current' => $current, 'sale' => $sale] = $promotions->range($product);
    $label = fn (array $prices) => collect($prices)->map(fn ($price) => '₱' . number_format($price, 2))->join(' - ');
@endphp

<span {{ $attributes->class('price') }}>
    <strong class="price__now">{{ $label($current) }}</strong>
    @if ($sale)
        <span class="price__before"><span class="visually-hidden">Regular price</span> <s>{{ $label($regular) }}</s></span>
        <span class="price__saving">{{ $sale->valueLabel() }}</span>
    @endif
</span>
