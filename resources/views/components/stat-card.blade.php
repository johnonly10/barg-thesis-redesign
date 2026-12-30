{{-- One figure. With "href" the whole figure is a link, "note" is a short line below the value. --}}
@props(['label', 'value', 'tone' => 'primary', 'valueId' => null, 'note' => null, 'href' => null])

@php($tag = $href ? 'a' : 'div')

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class("stat-card tone-$tone") }}>
    <p class="stat-card__label">{{ $label }}</p>
    <p class="stat-card__value" @if ($valueId) id="{{ $valueId }}" @endif>{{ $value }}</p>
    @if ($note)
        <p class="stat-card__note">{{ $note }}</p>
    @endif
</{{ $tag }}>
