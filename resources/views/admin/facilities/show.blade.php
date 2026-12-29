@extends('layouts.admin')

@php
    use App\Support\Reports\ReportFormat;

    $isAdmin = Auth::user()->isAdmin();
    $closed = $facility->isUnderMaintenance();
    $photos = collect([$facility->image, ...explode(',', (string) $facility->images)])->map(fn ($name) => trim($name))->filter()->unique()->take(9);
    $rooms = $facility->facilityAttributes->whereNotNull('room_name');
    $types = ['whole_place' => 'Whole place', 'individual' => 'Per person', 'both' => 'Per person or whole place'];
@endphp

@section('content')
    <x-admin.page-header :title="$facility->name" :crumbs="['Facilities' => route('admin.facilities.index'), $facility->name => null]">
        <a class="btn btn-outline-secondary" href="{{ route('admin.facilities.calendar', ['facility' => $facility->id]) }}"><i class="icon-calendar"></i> Calendar</a>
        @if ($isAdmin)
            <button class="btn btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#statusModal"><i class="icon-tool"></i> {{ $closed ? 'Open for booking' : 'Set maintenance' }}</button>
            <a class="btn btn-primary" href="{{ route('admin.facilities.edit', ['id' => $facility->id]) }}"><i class="icon-edit-3"></i> Edit</a>
        @endif
    </x-admin.page-header>

    @if ($facility->archived)
        <div class="alert alert-warning">This facility is archived. Customers cannot see it.</div>
    @elseif ($closed)
        <div class="alert alert-warning">Under maintenance: customers cannot reserve this facility.{{ $facility->status_note ? ' ' . $facility->status_note : '' }}</div>
    @endif

    <div class="stat-grid stat-grid--compact">
        <x-stat-card label="Reservations" :value="number_format($total)" icon="icon-calendar" :note="number_format($pending) . ' pending'" />
        <x-stat-card label="In use this month" :value="ReportFormat::value($utilization['rate'] ?? 0, 'percent')" icon="icon-pie-chart" tone="info" :note="($utilization['days'] ?? 0) . ' ' . Str::plural('day', $utilization['days'] ?? 0)" />
        <x-stat-card label="Revenue" :value="ReportFormat::value($revenue, 'money')" icon="icon-dollar-sign" tone="success" note="Completed reservations" />
        <x-stat-card label="Cancelled" :value="ReportFormat::value($cancellation, 'percent')" icon="icon-slash" tone="danger" note="Of all reservations" />
    </div>

    <div class="details-layout">
        <section class="wg-box">
            @if ($photos->isNotEmpty())
                <div class="photo-strip">
                    @foreach ($photos as $photo)
                        <img src="{{ asset('storage/' . $photo) }}" alt="{{ $loop->first ? $facility->name : '' }}" loading="lazy">
                    @endforeach
                </div>
            @endif
            <dl class="facts">
                <div><dt>Status</dt><dd><x-status-badge :status="$facility->status" /></dd></div>
                <div><dt>Category</dt><dd>{{ $types[$facility->facility_type] ?? $facility->facility_type }}</dd></div>
                <div><dt>Location</dt><dd>{{ $facility->location ?: 'Not set' }}</dd></div>
                <div><dt>Capacity</dt><dd>{{ $facility->totalCapacity() ? number_format($facility->totalCapacity()) . ' people' : 'Not set' }}</dd></div>
                <div><dt>Operating hours</dt><dd>{{ $facility->operating_hours ?: 'Not set' }}</dd></div>
                <div><dt>Requirements</dt><dd>
                    @if ($facility->requirements)
                        <a href="{{ asset('storage/' . $facility->requirements) }}" target="_blank" rel="noopener">Open the file</a>
                    @else
                        None
                    @endif
                </dd></div>
            </dl>
            @if ($facility->amenityList())
                <div class="tag-list">
                    @foreach ($facility->amenityList() as $amenity)
                        <span class="badge bg-secondary">{{ $amenity }}</span>
                    @endforeach
                </div>
            @endif
        </section>

        <div>
            <section class="wg-box">
                <div class="panel-heading">
                    <h2>Coming reservations</h2>
                    @if ($isAdmin)
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.facilities.reservations', ['facility' => $facility->id]) }}">View all</a>
                    @endif
                </div>
                <ul class="item-list">
                    @forelse ($upcoming as $payment)
                        <li>
                            <div class="item-list__body">
                                <a href="{{ route('admin.facilities.reservations.show', $payment->id) }}">{{ $payment->user->name ?? 'Deleted user' }}</a>
                                <small>{{ $payment->stay }}{{ $payment->availability?->facilityAttribute?->room_name ? ', ' . $payment->availability->facilityAttribute->room_name : '' }}</small>
                            </div>
                            <x-status-badge :status="$payment->status" />
                            <span class="item-list__end">{{ ReportFormat::value($payment->total_price, 'money') }}</span>
                        </li>
                    @empty
                        <li><p class="note-text">No open reservation is coming up.</p></li>
                    @endforelse
                </ul>
            </section>

            <x-admin.chart-panel title="Reservations per month" name="trend" hint="The last twelve months, without cancelled ones"
                :report="route('admin.report-center.show', ['report' => 'reservation-history', 'facility' => $facility->id])" empty="No reservation in the last twelve months." />

            <section class="wg-box">
                <div class="panel-heading"><h2>Rates</h2></div>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Name</th><th>Booking</th><th class="num">Rate</th><th>Valid</th></tr></thead>
                        <tbody>
                            @forelse ($facility->prices as $price)
                                <tr>
                                    <td><strong>{{ $price->name }}</strong></td>
                                    <td>{{ $price->price_type === 'whole' ? 'Whole place' : 'Per person' }}</td>
                                    <td class="num">{{ ReportFormat::value($price->value, 'money') }}</td>
                                    <td>{{ $price->date_from ? $price->date_from->format('M j, Y') . ' to ' . $price->date_to?->format('M j, Y') : 'Always' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4"><p class="note-text">No rate has been set.</p></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($rooms->isNotEmpty())
                <section class="wg-box">
                    <div class="panel-heading"><h2>Rooms</h2></div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>Room</th><th class="num">Capacity</th><th>For</th></tr></thead>
                            <tbody>
                                @foreach ($rooms as $room)
                                    <tr>
                                        <td><strong>{{ $room->room_name }}</strong></td>
                                        <td class="num">{{ number_format($room->capacity) }}</td>
                                        <td>{{ ['male' => 'Men', 'female' => 'Women'][$room->sex_restriction] ?? 'Everyone' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            <section class="wg-box">
                <div class="panel-heading"><h2>Description</h2></div>
                <p style="white-space: pre-line">{{ $facility->description }}</p>
            </section>
        </div>
    </div>

    @if ($isAdmin)
        <div class="modal fade" id="statusModal" tabindex="-1" aria-labelledby="statusModalTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="POST" action="{{ route('admin.facilities.status', $facility) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ $closed ? 'available' : 'maintenance' }}">
                    <div class="modal-header">
                        <h2 class="modal-title" id="statusModalTitle">{{ $closed ? 'Open for booking' : 'Set under maintenance' }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @if ($closed)
                            <p>Customers can reserve {{ $facility->name }} again.</p>
                        @else
                            <p>New reservations are refused until you open the facility again. Existing reservations are not changed{{ $upcoming->isNotEmpty() ? ', so please check the ones that are coming up' : '' }}.</p>
                            <div class="field-group mb-0">
                                <label class="form-label" for="status_note">Note for customers (optional)</label>
                                <input class="form-control" type="text" id="status_note" name="status_note" maxlength="255" placeholder="For example: Open again on March 1">
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">{{ $closed ? 'Open' : 'Set maintenance' }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    @pageData(['charts' => ['trend' => ['type' => 'stacked', 'labels' => $trend['labels'], 'series' => [['name' => 'Reservations', 'data' => $trend['values']]]]]])
    @vite('resources/js/pages/admin/facilities/show.js')
@endpush
