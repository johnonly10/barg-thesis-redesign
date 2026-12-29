@props(['title', 'icon' => 'icon-inbox', 'text' => null])

<div {{ $attributes->class('empty-state') }}>
    <div class="empty-icon"><i class="{{ $icon }}" aria-hidden="true"></i></div>
    <h4>{{ $title }}</h4>
    @if ($text)
        <p>{{ $text }}</p>
    @endif
    {{ $slot }}
</div>
