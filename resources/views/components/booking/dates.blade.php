{{--
    Date selection of a booking form: fixed dates when the price sets them, a calendar dialog otherwise.
    name:    prefix of the date fields ("" or "whole_")
    modal:   prefix of the dialog and its calendar ("", "shared-" or "whole-")
    display: prefix of the chosen dates below the title
    price:   price with a fixed period
    fields:  send the fixed period too: "plain", or "id" when the scripts read it
    legend:  colour => meaning
    The slot attributes of "calendar" are added to the calendar element.
--}}
@props(['name' => '', 'modal' => '', 'display' => '', 'price' => null, 'errorId' => null, 'legend' => [], 'fields' => false, 'calendar' => null])

@php
    $modalId = Str::camel($modal . 'calendar-modal');
    $format = fn ($date) => $date ? \Carbon\Carbon::parse($date)->format('F d, Y') : 'Not set';
@endphp

@if ($price)
    <x-booking.section icon="fa-calendar-alt" title="Available Date Range">
        @if ($fields)
            <input type="hidden" @if ($fields === 'id') id="date_from" @endif name="date_from" value="{{ $price->date_from }}">
            <input type="hidden" @if ($fields === 'id') id="date_to" @endif name="date_to" value="{{ $price->date_to }}">
        @endif
        <dl class="booking-dates">
            <div><dt>From</dt><dd>{{ $format($price->date_from) }}</dd></div>
            <div><dt>To</dt><dd>{{ $format($price->date_to) }}</dd></div>
        </dl>
    </x-booking.section>
@else
    <x-booking.section icon="fa-calendar-alt" title="Select Dates">
        <input type="hidden" id="{{ $name }}date_from" name="{{ $name }}date_from" required>
        <input type="hidden" id="{{ $name }}date_to" name="{{ $name }}date_to" required>

        <dl class="booking-dates">
            <div><dt>Start Date</dt><dd id="{{ $display }}start-date-display"></dd></div>
            <div><dt>End Date</dt><dd id="{{ $display }}end-date-display"></dd></div>
        </dl>

        @if ($errorId)
            <div id="{{ $errorId }}" class="error-message"></div>
        @endif

        <button type="button" class="btn btn-outline-primary w-100" data-bs-toggle="modal" data-bs-target="#{{ $modalId }}">
            <i class="fa fa-calendar" aria-hidden="true"></i> Open Calendar
        </button>
    </x-booking.section>

    <div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}Label" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="{{ $modalId }}Label">Select Dates</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body booking-calendar">
                    <div id="{{ $modal }}calendar" {{ $calendar?->attributes }}></div>
                    <div class="booking-calendar__side">
                        <dl class="booking-dates">
                            <div><dt>Start Date</dt><dd id="{{ $modal }}modal-start-date">Not selected</dd></div>
                            <div><dt>End Date</dt><dd id="{{ $modal }}modal-end-date">Not selected</dd></div>
                        </dl>
                        @if ($legend)
                            <ul class="booking-legend" aria-label="Legend">
                                @foreach ($legend as $color => $meaning)
                                    <li><span class="box bg-{{ $color }}"></span>{{ $meaning }}</li>
                                @endforeach
                            </ul>
                        @endif
                        <button type="button" class="btn btn-primary w-100" data-bs-dismiss="modal" id="{{ $modal }}confirm-dates">
                            Confirm Selection
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
