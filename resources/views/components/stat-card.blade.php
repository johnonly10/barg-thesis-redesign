{{-- One figure. With "href" the whole tile is a link, "note" is a short line below the value. --}}
@props(['label', 'value', 'icon', 'tone' => 'primary', 'valueId' => null, 'note' => null, 'href' => null])

@php($tag = $href ? 'a' : 'div')

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class("stat-card tone-$tone") }}>
    <span class="stat-card__icon"><i class="{{ $icon }}" aria-hidden="true"></i></span>
    <div>
        <p class="stat-card__label">{{ $label }}</p>
        <p class="stat-card__value" @if ($valueId) id="{{ $valueId }}" @endif>{{ $value }}</p>
        @if ($note)
            <p class="stat-card__note">{{ $note }}</p>
        @endif
    </div>
</{{ $tag }}>
