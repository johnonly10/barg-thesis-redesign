{{-- Date ranges and times of a reservation; the ranges are set by ReservationPeriodService::attachTo(). --}}
@props(['payment'])
@inject('periods', 'App\Services\Shared\ReservationPeriodService')

<ul class="schedule">
    @forelse ($payment->grouped_dates as $range)
        <li>
            <i class="fa-regular fa-calendar" aria-hidden="true"></i>
            <strong>{{ $periods->format($range['start'], $range['end']) }}</strong>
            @if ($range['time_start'] && $range['time_end'])
                <span>{{ \Carbon\Carbon::parse($range['time_start'])->format('h:i A') }} -
                    {{ \Carbon\Carbon::parse($range['time_end'])->format('h:i A') }}</span>
            @endif
        </li>
    @empty
        <li>No dates available</li>
    @endforelse
</ul>
