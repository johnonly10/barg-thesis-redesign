{{-- Running promotion with its code and end. --}}
@props(['promotion'])

@php
    $link = match ($promotion->kind) {
        'sale' => route('shop.index', ['only' => ['sale']]),
        default => route('shop.index'),
    };
@endphp

<article {{ $attributes->class('promo') }}>
    <p class="promo__value">{{ $promotion->valueLabel() }}</p>
    <div class="promo__text">
        <h3>{{ $promotion->name }}</h3>
        @if ($promotion->description)
            <p>{{ $promotion->description }}</p>
        @endif
        @if ($promotion->kind === 'bundle')
            <p>Together: {{ $promotion->products->pluck('name')->join(' + ') }}</p>
        @endif
        @if ($promotion->min_spend)
            <p>For orders of ₱{{ number_format($promotion->min_spend, 2) }} or more.</p>
        @endif
        @if ($promotion->ends_at)
            <x-countdown :until="$promotion->ends_at" />
        @endif
    </div>
    <div class="promo__action">
        @if ($promotion->code)
            <button type="button" class="promo__code" data-copy="{{ $promotion->code }}" aria-label="Copy code {{ $promotion->code }}">
                {{ $promotion->code }} <i class="fa-regular fa-copy" aria-hidden="true"></i>
            </button>
        @endif
        <a href="{{ $link }}" class="btn btn-accent">Shop Now</a>
    </div>
</article>
