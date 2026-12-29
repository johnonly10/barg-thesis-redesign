{{-- Dates of a reservation, with consecutive days joined into one range. --}}
@props(['payment', 'badge' => false])
@inject('periods', 'App\Services\Shared\ReservationPeriodService')

@php
    $dates = $payment->grouped_availabilities?->isNotEmpty()
        ? $payment->grouped_availabilities->sortBy('date_from')
        : collect([$payment->availability])->filter();
@endphp

@forelse ($periods->group($dates) as $range)
    <div class="date-range">
        <span @class(['badge bg-info' => $badge])>{{ $periods->format($range['start'], $range['end']) }}</span>
    </div>
@empty
    --
@endforelse
