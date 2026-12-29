{{--
    Facility in the list of rentals; `compact` is the short version for the homepage, `compare` adds the comparison box.
    Load facilities with FacilityCatalogService, which adds the rating and the number of bookings.
--}}
@props(['facility', 'compact' => false, 'compare' => false])
@inject('catalog', 'App\Services\Shared\FacilityCatalogService')

@php
    $type = [
        'whole_place' => 'Whole Place Reservation',
        'individual' => 'Individual Reservation',
        'both' => 'Individual or Whole Place Reservation',
    ][$facility->facility_type] ?? ucfirst($facility->facility_type);
    $number = fn ($room) => preg_replace('/[^0-9]/', '', $room->room_name);
    $range = fn ($rooms, $prefix) => $prefix . $number($rooms->first())
        . ($rooms->count() > 1 ? '-' . $prefix . $number($rooms->last()) : '');
    $rooms = in_array($facility->facility_type, ['individual', 'both'])
        ? $facility->facilityAttributes->filter->room_name->sortBy($number, SORT_NATURAL)->values()
        : collect();
    $capacity = $catalog->capacity($facility);
    $starting = $catalog->startingPrice($facility);
    $services = $catalog->services($facility);
    $bookings = (int) $facility->bookings_count;
@endphp

<article class="item-card item-card--wide">
    <div class="item-card__media">
        <img class="item-card__image" src="{{ asset('storage/' . $facility->image) }}" alt="" width="640" height="480"
            loading="lazy" decoding="async">
        <div class="item-card__badges"><span class="badge bg-success">{{ $type }}</span></div>
    </div>

    <div class="item-card__body">
        <h2 class="item-card__title">
            <a href="{{ route('user.facilities.details', ['slug' => $facility->slug]) }}">{{ $facility->name }}</a>
        </h2>
        @if ($facility->rating || $bookings > 0)
            <p class="item-card__proof">
                <x-rating :value="$facility->rating" :count="$facility->reviews_count" />
                @if ($bookings > 0)
                    <span>Booked {{ $bookings }} {{ Str::plural('time', $bookings) }}</span>
                @endif
            </p>
        @endif
        <p class="item-card__text">{{ $facility->description }}</p>
        @if ($starting)
            <p class="facility-from">From <strong>₱{{ number_format($starting->value, 2) }}</strong></p>
        @endif

        <dl class="facility-facts">
            @if (!$compact && $facility->prices->isNotEmpty())
                <div>
                    <dt><i class="fas fa-tag" aria-hidden="true"></i> Pricing</dt>
                    <dd>
                        @foreach ($facility->prices->take(2) as $price)
                            <span>{{ $price->name }}: ₱{{ number_format($price->value, 2) }}</span>
                        @endforeach
                        @if ($facility->prices->count() > 2)
                            <details>
                                <summary>+{{ $facility->prices->count() - 2 }} more</summary>
                                @foreach ($facility->prices->skip(2) as $price)
                                    <span>{{ $price->name }}: ₱{{ number_format($price->value, 2) }}</span>
                                @endforeach
                            </details>
                        @endif
                    </dd>
                </div>
            @endif
            @if ($capacity)
                <div><dt><i class="fas fa-users" aria-hidden="true"></i> Total Capacity</dt><dd>{{ number_format($capacity) }} People</dd></div>
            @endif
            @if (!$compact && $rooms->isNotEmpty())
                <div><dt><i class="fas fa-door-open" aria-hidden="true"></i> Room Range</dt><dd>Room {{ $range($rooms, '') }}</dd></div>
                <div>
                    <dt><i class="fas fa-bed" aria-hidden="true"></i> Room Capacities</dt>
                    <dd>
                        @foreach ($rooms->filter->capacity->groupBy('capacity') as $persons => $group)
                            <span>{{ $range($group, 'R') }}: {{ $persons }} People</span>
                        @endforeach
                    </dd>
                </div>
            @endif
            @if (!$compact && $services->isNotEmpty())
                <div>
                    <dt><i class="fas fa-circle-plus" aria-hidden="true"></i> Add-on Services</dt>
                    <dd>@foreach ($services->take(3) as $service)<span>{{ $service->name }}</span>@endforeach</dd>
                </div>
            @endif
        </dl>

        <a href="{{ route('user.facilities.details', ['slug' => $facility->slug]) }}" class="btn btn-outline-primary item-card__action"
            tabindex="-1" aria-hidden="true">{{ $compact ? 'View Details' : 'Check Dates and Reserve' }}</a>
        @if ($compare)
            <label class="facility-compare">
                <input type="checkbox" data-compare="{{ $facility->id }}"> Compare<span class="visually-hidden"> {{ $facility->name }}</span>
            </label>
        @endif
    </div>
</article>
