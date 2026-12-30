@extends('layouts.guest')

@section('content')
    <x-header :title="last($breadcrumbs)['label']" :breadcrumbs="$breadcrumbs" />

    <main class="container page-section">
        <x-steps :steps="['Cart', 'Pick-up schedule', 'Confirmed']" :current="2" label="Checkout progress" />
        <x-flash />
        <form name="checkout-form" action="{{ route('cart.place.an.order') }}" method="POST" class="checkout">
            @csrf
            <input type="hidden" name="reservation_date" id="reservation_date">
            <input type="hidden" name="time_slot" id="time_slot">
            <input type="hidden" name="shown_total" value="{{ $summary['total'] }}">

            <section class="wg-box">
                <h2>Select Date &amp; Time</h2>
                <p>Reservations are only available from <strong>Monday to Thursday</strong>.</p>
                <ul class="booking-legend" aria-label="Legend">
                    <li><span class="box bg-danger"></span>Fully Booked</li>
                    <li><span class="box bg-secondary"></span>Unavailable</li>
                </ul>

                <div id="calendar"></div>

                <p aria-live="polite">Selected: <strong id="displayDate">None</strong> at <strong id="displayTime">None</strong></p>

                <div id="timeSlotContainer" class="d-none">
                    <p id="slotDisplay" class="d-none">Available Slots: <strong id="selectedSlots">50</strong></p>
                    <div class="time-slots">
                        @foreach ($timeSlots as $time)
                            <button class="btn btn-outline-primary time-btn" type="button" data-time="{{ $time }}">{{ $time }}</button>
                        @endforeach
                    </div>
                </div>
            </section>

            <div class="checkout__side">
                @include('shared.partials.user-info', ['user' => $user])

                <section class="wg-box action-panel">
                    <h2>Your Order</h2>
                    <dl class="price-list">
                        @foreach ($items as $item)
                            <div><dt>{{ $item->name }} x {{ $item->qty }}</dt><dd>₱{{ number_format($item->price * $item->qty, 2) }}</dd></div>
                        @endforeach
                    </dl>
                    @include('user.cart.partials.totals')
                    <a href="{{ route('cart.index') }}">Change quantities or add a code</a>
                    <button type="button" class="btn btn-primary btn-lg w-100" id="placeReservationBtn" disabled>Place Reservation</button>
                    <ul class="assurance">
                        <li><i class="fa-regular fa-money-bill" aria-hidden="true"></i> You pay at the cashier when you pick up</li>
                        <li><i class="fa-regular fa-receipt" aria-hidden="true"></i> No extra fees are added</li>
                    </ul>
                </section>
            </div>
        </form>
    </main>
@endsection

@push('styles')
    @vite('resources/css/pages/user/checkout/index.css')
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.17/index.global.min.js"></script>
    @vite('resources/js/pages/user/checkout/index.js')
@endpush
