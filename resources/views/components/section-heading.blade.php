{{-- Heading of a homepage section with a short text and a link to the full list. --}}
@props(['title', 'text' => null, 'link' => null, 'linkText' => null])

<div class="section-heading">
    <div>
        <h2>{{ $title }}</h2>
        @if ($text)
            <p>{{ $text }}</p>
        @endif
    </div>
    @if ($link)
        <a href="{{ $link }}" class="section-heading__link">{{ $linkText }} <i class="fa-regular fa-arrow-right" aria-hidden="true"></i></a>
    @endif
</div>
