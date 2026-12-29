@extends('layouts.customer', [
    'title' => 'Reservation History',
    'text' => 'Showing reservation history from the last 30 days. This includes completed, canceled, and reserved facility bookings.',
])

@section('account')
    @forelse ($payments as $payment)
        @include('user.reservations.partials.reservation-card')
    @empty
        <x-empty-state class="wg-box" icon="fas fa-calendar-times" title="No Reservation History Found"
            text="You haven't completed any facility reservations in the last 30 days.">
            <a href="{{ route('user.facilities.index') }}" class="btn btn-primary">Browse Facilities</a>
        </x-empty-state>
    @endforelse

    {{ $payments->links('pagination::bootstrap-5') }}
@endsection
