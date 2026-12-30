@extends('layouts.guest')

@section('title', $facility->name)

@section('content')
    @php
        $images = collect([$facility->image, ...explode(',', $facility->images ?? '')])
            ->map(fn ($image) => trim($image))->filter()->map(fn ($image) => asset('storage/' . $image));
        $fees = $facility->addons->filter(fn ($addon) => $addon->price_type === 'flat_rate' && $addon->is_refundable
            && $addon->show === 'both' && $addon->is_available);
        $form = match (true) {
            $facility->facility_type === 'whole_place' => 'whole-place',
            $facility->facility_type === 'individual' => 'individual',
            $facility->isBookedByRoom() => 'rooms',
            $facility->isBookedByCapacity() => 'building',
            default => null,
        };
    @endphp

    <x-header :title="last($breadcrumbs)['label']" :breadcrumbs="$breadcrumbs" compact />

    <main class="container page-section facility">
        <div class="facility__media">
            <x-gallery :images="$images" :name="$facility->name" />

            @if ($fees->isNotEmpty())
                <section class="wg-box">
                    <h2>Refundable Fee</h2>
                    @foreach ($fees as $fee)
                        <details class="facility__fee">
                            <summary><span>{{ $fee->name }}</span> <strong class="amount">₱{{ number_format($fee->base_price, 2) }}</strong></summary>
                            <p>{{ $fee->description ?: 'No description available.' }}</p>
                        </details>
                    @endforeach
                </section>
            @endif

            @if ($facility->amenityList())
                <section class="wg-box">
                    <h2>Amenities</h2>
                    <ul class="assurance">
                        @foreach ($facility->amenityList() as $amenity)
                            <li><i class="fa-regular fa-check" aria-hidden="true"></i> {{ $amenity }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="wg-box">
                <ul class="nav nav-tabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-description-tab" type="button" data-bs-toggle="tab"
                            data-bs-target="#tab-description" role="tab" aria-controls="tab-description" aria-selected="true">Description</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-rules-tab" type="button" data-bs-toggle="tab" data-bs-target="#tab-rules"
                            role="tab" aria-controls="tab-rules" aria-selected="false">Rules &amp; Regulations</button>
                    </li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active facility__text" id="tab-description" role="tabpanel" aria-labelledby="tab-description-tab">
                        @php($inList = false)
                        @foreach (array_filter(array_map('trim', explode("\n", $facility->description ?? ''))) as $line)
                            @if (str_contains($line, ':') || !$inList)
                                <p>{{ $line }}</p>
                            @else
                                <p class="facility__point">{{ $line }}</p>
                            @endif
                            @php($inList = str_contains($line, ':') || ($inList && !str_ends_with($line, '.')))
                        @endforeach
                    </div>
                    <div class="tab-pane fade facility__text" id="tab-rules" role="tabpanel" aria-labelledby="tab-rules-tab">
                        @forelse (array_filter(array_map('trim', preg_split('/(?=\d+\.)/', $facility->rules_and_regulations ?? ''))) as $rule)
                            @php($lines = array_values(array_filter(array_map('trim', explode("\n", $rule)))))
                            <p><strong>{{ $lines[0] }}</strong></p>
                            @foreach (array_slice($lines, 1) as $line)
                                <p class="facility__point">{{ $line }}</p>
                            @endforeach
                        @empty
                            <p>No rules have been added.</p>
                        @endforelse
                        <p class="facility__hint">Please read all rules carefully before making a reservation.</p>
                    </div>
                </div>
            </section>

            @if ($services->isNotEmpty())
                <section class="wg-box">
                    <h2>Add-on Services</h2>
                    <dl class="price-list">
                        @foreach ($services as $service)
                            <div>
                                <dt>{{ $service->name }} <small>{{ $service->description }}</small></dt>
                                <dd>₱{{ number_format($service->base_price, 2) }} {{ ['per_unit' => 'per unit', 'per_night' => 'per day', 'per_item' => 'per item', 'per_hour' => 'per hour'][$service->price_type] ?? '' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif

            <section class="wg-box">
                <h2>Good to Know</h2>
                <ul class="assurance">
                    <li><i class="fa-regular fa-file-check" aria-hidden="true"></i> BaRG checks your document before the reservation is final</li>
                    <li><i class="fa-regular fa-calendar-xmark" aria-hidden="true"></i> Reservations that are unpaid two weeks before the first day are canceled</li>
                    <li><i class="fa-regular fa-list-check" aria-hidden="true"></i> You see every charge before you confirm</li>
                    <li><i class="fa-regular fa-message" aria-hidden="true"></i> <a href="{{ route('home.contact') }}">Ask BaRG about this facility</a></li>
                </ul>
            </section>

            <x-reviews :reviews="$reviews" :action="route('reviews.facility', $facility)" verified="Verified guest" />
        </div>

        <div class="wg-box action-panel facility__form" id="reserve">
            <x-steps :steps="['Dates and rate', 'Documents', 'Sent']" :current="1" label="Reservation progress" />
            <x-flash />
            @if ($errors->hasAny(['price_id', 'client_type', 'whole_client_type', 'date_from', 'date_to', 'whole_date_from', 'whole_date_to', 'booking_type', 'facility_type', 'total_price']))
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            <div>
                <h2>{{ $facility->name }}</h2>
                @if ($facility->location || $facility->operating_hours)
                    <p class="facility__hint">{{ collect([$facility->location, $facility->operating_hours])->filter()->join(', ') }}</p>
                @endif
                @if ($reviews['total'])
                    <a href="#reviews"><x-rating :value="$reviews['average']" :count="$reviews['total']" /></a>
                @endif
            </div>

            @if ($facility->isUnderMaintenance())
                <div class="alert alert-warning" role="status">This facility is under maintenance and cannot be reserved at the moment.{{ $facility->status_note ? ' ' . $facility->status_note : '' }}</div>
            @endif

            <form action="{{ route('facility.reserve') }}" method="POST" @if ($facility->isUnderMaintenance()) hidden @endif>
                @csrf
                <input type="hidden" name="facility_id" value="{{ $facility->id }}">
                <input type="hidden" name="total_price" id="total-price-field" value="0">
                <input type="hidden" name="facility_type" value="{{ $facility->facility_type }}">
                <input type="hidden" name="selected_price" id="selected_price">
                @if ($facility->facility_type === 'individual')
                    <input type="hidden" name="facility_attribute_id" value="{{ $availableRoom?->id }}">
                @endif

                @if ($form)
                    @include("user.facilities.partials.{$form}")
                @endif

                <button type="submit" class="btn btn-primary btn-lg w-100" id="reserve-btn">Reserve</button>
            </form>
        </div>
    </main>

    @if ($similar->isNotEmpty())
        <section class="container product__related">
            <h2 class="section-title">Similar Facilities</h2>
            <div class="item-grid facility-grid">
                @foreach ($similar as $other)
                    <x-facility-card :facility="$other" compact />
                @endforeach
            </div>
        </section>
    @endif

    <div class="sticky-action" data-sticky-action="#reserve" hidden>
        <strong>{{ $facility->name }}</strong>
        <a href="#reserve" class="btn btn-primary">Reserve</a>
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/user/facilities/show.css')
@endpush

@prepend('scripts')
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.17/index.global.min.js"></script>
@endprepend

@push('scripts')
    @vite('resources/js/pages/user/facilities/show.js')
@endpush
