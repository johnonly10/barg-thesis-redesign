{{-- Progress of a checkout or of an order. `current` is the number of the active step; a higher number means all are done. --}}
@props(['steps', 'current', 'label' => 'Progress'])

<ol {{ $attributes->class('steps') }} aria-label="{{ $label }}">
    @foreach ($steps as $step)
        <li @class(['is-done' => $loop->iteration < $current, 'is-current' => $loop->iteration === $current])
            @if ($loop->iteration === $current) aria-current="step" @endif>
            <span class="steps__mark" aria-hidden="true">
                @if ($loop->iteration < $current)<i class="fa-solid fa-check"></i>@else{{ $loop->iteration }}@endif
            </span>
            <span>{{ $step }}@if ($loop->iteration < $current)<span class="visually-hidden"> (done)</span>@endif</span>
        </li>
    @endforeach
</ol>
