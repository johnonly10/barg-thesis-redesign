@extends('layouts.admin')

@section('content')
    <x-admin.page-header title="Reservation Calendar" :crumbs="['Facility Reservations' => route('admin.facilities.reservations'), 'Calendar' => null]">
        <a class="btn btn-outline-secondary" href="{{ route('admin.facilities.reservations') }}"><i class="icon-list"></i> List</a>
    </x-admin.page-header>

    <div class="wg-box calendar" id="calendar" aria-busy="true">
        <div class="calendar__bar">
            <div class="calendar__month">
                <button class="btn btn-outline-secondary" type="button" data-step="-1" aria-label="Previous month"><i class="icon-chevron-left"></i></button>
                <h2 id="calendar-title" aria-live="polite"></h2>
                <button class="btn btn-outline-secondary" type="button" data-step="1" aria-label="Next month"><i class="icon-chevron-right"></i></button>
                <button class="btn btn-outline-secondary" type="button" data-today>Today</button>
            </div>
            <div class="calendar__filters">
                <select class="form-select" id="calendar-facility" aria-label="Facility">
                    <option value="">All facilities</option>
                    @foreach ($facilities as $facility)
                        <option value="{{ $facility->id }}" @selected(request('facility') == $facility->id)>{{ $facility->name }}</option>
                    @endforeach
                </select>
                <select class="form-select" id="calendar-status" aria-label="Status">
                    <option value="">All but cancelled</option>
                    <option value="pending">Pending</option>
                    <option value="reserved">Reserved</option>
                    <option value="completed">Completed</option>
                    <option value="canceled">Cancelled</option>
                </select>
            </div>
        </div>

        <div id="calendar-conflicts" class="alert alert-danger" role="alert" hidden></div>

        <ul class="calendar__legend" aria-label="Legend">
            <li><span class="calendar__dot is-pending"></span> Pending</li>
            <li><span class="calendar__dot is-reserved"></span> Reserved</li>
            <li><span class="calendar__dot is-completed"></span> Completed</li>
            <li data-day-legend hidden><span class="calendar__dot is-full"></span> Full day</li>
            <li data-day-legend hidden><span class="calendar__dot is-partly"></span> Places left</li>
            <li data-day-legend hidden><span class="calendar__dot is-free"></span> Free</li>
        </ul>

        <div class="calendar__weekdays" aria-hidden="true">
            @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $day)
                <span>{{ $day }}</span>
            @endforeach
        </div>
        <div class="calendar__grid" id="calendar-grid"></div>
        <p class="note-text">Choose a day to see its reservations. With one facility selected, every day also shows if it is free, partly booked or full.</p>
    </div>

    <div class="modal fade" id="dayModal" tabindex="-1" aria-labelledby="dayModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="dayModalTitle"></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="dayModalBody"></div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/admin/facilities/reservations/calendar.css')
@endpush

@push('scripts')
    @pageData(['calendarUrl' => route('admin.facilities.calendar.data')])
    @vite('resources/js/pages/admin/facilities/reservations/calendar.js')
@endpush
