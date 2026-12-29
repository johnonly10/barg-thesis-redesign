@extends('layouts.customer', ['title' => 'Reservation'])

@section('account')
    @forelse ($payments as $payment)
        @include('user.reservations.partials.reservation-card')
    @empty
        <x-empty-state class="wg-box" icon="fas fa-calendar-times" title="No Facility Reservations Found"
            text="You haven't made any facility reservations yet.">
            <a href="{{ route('user.facilities.index') }}" class="btn btn-primary">Browse Facilities</a>
        </x-empty-state>
    @endforelse

    {{ $payments->links('pagination::bootstrap-5') }}
@endsection
