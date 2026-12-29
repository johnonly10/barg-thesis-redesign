{{-- Average rating as stars. Shows nothing while there are no reviews. --}}
@props(['value', 'count' => null])

@if ($value)
    <span {{ $attributes->class('rating') }}>
        <span class="rating__stars" style="--rating: {{ round($value, 1) }}" role="img" aria-label="{{ number_format($value, 1) }} out of 5 stars"></span>
        @isset($count)
            <span class="rating__count"><strong>{{ number_format($value, 1) }}</strong> ({{ $count }})</span>
        @endisset
    </span>
@endif
