@extends('layouts.guest')

@section('content')
    @php
        $peso = fn ($amount) => '₱' . number_format($amount, 2);
        // Only these values can still be changed on this page; the others stay in the session.
        $confirmed = match ($facility->facility_type) {
            'individual' => ['facility_attribute_id', 'date_from', 'date_to'],
            'whole_place' => ['date_from', 'date_to', 'time_start', 'time_end'],
            default => [],
        };
    @endphp

    <x-header title="Facility Checkout" :breadcrumbs="$breadcrumbs" />

    <main class="container page-section">
        <x-steps :steps="['Dates and rate', 'Documents', 'Sent']" :current="2" label="Reservation progress" />
        <x-flash />
        <form name="checkout-form" action="{{ route('user.facilities.placeReservation') }}" method="POST"
            enctype="multipart/form-data" class="checkout">
            @csrf
            <input type="hidden" name="facility_id" value="{{ $reservationData['facility_id'] }}">
            @foreach ($confirmed as $name)
                <input type="hidden" name="{{ $name }}" value="{{ old($name, $reservationData[$name] ?? '') }}">
            @endforeach

            <section class="wg-box">
                <h2>Reservation Summary</h2>
                <dl class="price-list">
                    @foreach ($receipt['rows'] as $label => $value)
                        <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                    @endforeach
                </dl>

                @if ($receipt['addons'])
                    <h3>Add-Ons</h3>
                    <dl class="price-list">
                        @foreach ($receipt['addons'] as $addon)
                            <div>
                                <dt>{{ $addon['name'] }} @if ($addon['dates']) <small>{{ $addon['dates'] }}</small> @endif</dt>
                                <dd>{{ $peso($addon['total']) }}</dd>
                            </div>
                        @endforeach
                        <div class="price-list__sum"><dt>Add-ons Total</dt><dd>{{ $peso($receipt['addonsTotal']) }}</dd></div>
                    </dl>
                @endif

                <dl class="price-list">
                    <div class="price-list__sum"><dt>Subtotal</dt><dd>{{ $peso($receipt['subtotal']) }}</dd></div>
                </dl>

                @if ($receipt['refundables'])
                    <h3>Refundable Add-Ons</h3>
                    <dl class="price-list">
                        @foreach ($receipt['refundables'] as $addon)
                            <div><dt>{{ $addon['name'] }}</dt><dd>{{ $peso($addon['total']) }}</dd></div>
                        @endforeach
                        <div class="price-list__sum"><dt>Refundable Add-ons Total</dt><dd>{{ $peso($receipt['refundableTotal']) }}</dd></div>
                    </dl>
                @endif

                <dl class="price-list">
                    <div class="price-list__total"><dt>Total Price</dt><dd>{{ $peso($receipt['total']) }}</dd></div>
                </dl>
            </section>

            <div class="checkout__side">
                <section class="wg-box">
                    <h2>Personal Information</h2>
                    <dl class="detail-list">
                        <div><dt>Full Name</dt><dd>{{ $user->name }}</dd></div>
                        <div><dt>Phone Number</dt><dd>{{ $user->phone_number }}</dd></div>
                        <div><dt>Email</dt><dd>{{ $user->email }}</dd></div>
                    </dl>
                </section>

                <section class="wg-box action-panel">
                    <h2>Requirements &amp; Documents</h2>
                    @if ($facility->requirements)
                        <a href="{{ asset('storage/facilities/' . basename($facility->requirements)) }}" download class="btn btn-outline-primary">
                            <i class="fas fa-download" aria-hidden="true"></i> Download Requirements
                        </a>
                    @else
                        <p>No requirements document available</p>
                    @endif
                    <x-form.file name="qualification" label="Upload Qualification Document"
                        hint="PDF, DOC, JPG, JPEG, PNG files (Max 1MB)" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required />
                </section>

                @if ($requiresDiscountProof)
                    <section class="wg-box">
                        <h2>Discount Proof Required</h2>
                        <x-form.file name="discount_proof" label="Upload Discount Proof" hint="JPG, PNG, or PDF (Max 1MB)"
                            accept=".jpg,.jpeg,.png,.pdf" required />
                    </section>
                @endif

                <section class="wg-box">
                    <h2>What Happens Next</h2>
                    <ul class="assurance">
                        <li><i class="fa-regular fa-file-check" aria-hidden="true"></i> BaRG checks your document</li>
                        <li><i class="fa-regular fa-money-bill" aria-hidden="true"></i> You pay at least two weeks before the first day, or the reservation is canceled</li>
                        <li><i class="fa-regular fa-bell" aria-hidden="true"></i> You are notified about every change</li>
                    </ul>
                </section>
                <button type="submit" class="btn btn-primary btn-lg w-100">Confirm Reservation</button>
                <a href="{{ route('user.facilities.details', $facility->slug) }}" class="btn btn-secondary w-100 mt-2">Change Dates or Rate</a>
            </div>
        </form>
    </main>
@endsection

@push('scripts')
    @vite('resources/js/pages/user/facilities/checkout.js')
@endpush
