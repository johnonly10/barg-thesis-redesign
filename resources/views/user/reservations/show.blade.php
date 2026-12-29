@extends('layouts.customer', ['title' => 'Reservation Details'])

@section('account')
    @php($facility = $payment->availability->facility)
    @php($room = $payment->availability->facilityAttribute)

    <div class="wg-box">
        <div class="record-card__head">
            <div>
                <h2>{{ $facility->name }}</h2>
                <p>{{ ucfirst(str_replace('_', ' ', $facility->facility_type)) }}</p>
            </div>
            <x-status-badge :status="$payment->status" />
        </div>

        @if ($payment->status !== 'canceled')
            <x-steps :steps="['Sent', 'Document approved', 'Reserved', 'Completed']" label="Reservation status"
                :current="match (true) {
                    $payment->status === 'completed' => 5,
                    $payment->status === 'reserved' => 4,
                    $qualificationApproval?->status === 'approved' => 3,
                    default => 2,
                }" />
        @elseif ($payment->cancellation_reason)
            <div class="alert alert-danger" role="alert">{{ $payment->cancellation_reason }}</div>
        @endif

        <x-reservation-schedule :payment="$payment" />

        <p>{{ Str::limit($facility->description, 200) }}</p>

        @if ($room)
            <dl class="detail-list">
                <div><dt>Room/Area</dt><dd>{{ $room->room_name }}</dd></div>
                @if ($room->capacity)
                    <div><dt>Capacity</dt><dd>{{ $room->capacity }} person(s)</dd></div>
                @endif
                @if ($room->sex_restriction)
                    <div><dt>Restriction</dt><dd>{{ ucfirst($room->sex_restriction) }} only</dd></div>
                @endif
            </dl>
        @endif
    </div>

    @if ($qualificationApproval)
        <div class="wg-box">
            <div class="record-card__head">
                <h2>Qualification Status</h2>
                <x-status-badge :status="$qualificationApproval->status" />
            </div>
            <dl class="detail-list">
                <div><dt>Submitted</dt><dd>{{ $qualificationApproval->created_at->format('M d, Y H:i') }}</dd></div>
                @if ($qualificationApproval->updated_at != $qualificationApproval->created_at)
                    <div><dt>Last Updated</dt><dd>{{ $qualificationApproval->updated_at->format('M d, Y H:i') }}</dd></div>
                @endif
                @if ($qualificationApproval->qualification)
                    <div>
                        <dt>Document</dt>
                        <dd><a href="{{ asset('storage/' . $qualificationApproval->qualification) }}" target="_blank">View Document</a></dd>
                    </div>
                @endif
            </dl>
        </div>
    @endif

    @if ($addons->isNotEmpty())
        <div class="wg-box">
            <h2>Add-ons</h2>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Add-on Name</th>
                            <th>Price</th>
                            <th>Billing Cycle</th>
                            <th>Date From</th>
                            <th>Date To</th>
                            <th>Quantity</th>
                            <th>Days</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($addons as $addon)
                            <tr>
                                <td>{{ $addon['name'] }}</td>
                                <td>₱{{ number_format($addon['base_price'], 2) }}</td>
                                <td>{{ ucfirst(str_replace('_', ' ', $addon['billing_cycle'])) }}</td>
                                @foreach (['date_from', 'date_to'] as $date)
                                    <td>{{ $addon[$date] ? \Carbon\Carbon::parse($addon[$date])->format('M d, Y') : 'N/A' }}</td>
                                @endforeach
                                <td>{{ $addon['quantity'] ?? 'N/A' }}</td>
                                <td>{{ $addon['days'] ?? 'N/A' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="wg-box">
        <h2>Payment Summary</h2>
        <dl class="price-list">
            <div><dt>Reservation Price</dt><dd>₱{{ number_format($payment->total_price, 2) }}</dd></div>

            @if ($refundables['items']->isNotEmpty())
                @foreach ($refundables['items'] as $addon)
                    <div><dt>{{ $addon->name }} (refundable)</dt><dd>₱{{ number_format($addon->base_price, 2) }}</dd></div>
                @endforeach
                <div>
                    <dt>Refundable Status</dt>
                    <dd>
                        <x-status-badge :status="in_array($refundables['status'], ['paid', 'refunded', 'forfeit']) ? $refundables['status'] : 'unpaid'" />
                    </dd>
                </div>
                @if ($refundables['downpayment'] > 0)
                    <div><dt>Downpayment</dt><dd>₱{{ number_format($refundables['downpayment'], 2) }}</dd></div>
                @endif
                <div><dt>Refundable Total</dt><dd>₱{{ number_format($refundables['total'], 2) }}</dd></div>
            @endif

            <div class="price-list__total">
                <dt>Total Amount</dt>
                <dd>₱{{ number_format($payment->total_price + $refundables['total'], 2) }}</dd>
            </div>
            <div><dt>Payment Date</dt><dd>{{ $payment->created_at->format('M d, Y H:i') }}</dd></div>
            @if ($payment->discount_proof_path)
                <div>
                    <dt>Discount Proof</dt>
                    <dd><a href="{{ asset('storage/' . $payment->discount_proof_path) }}" target="_blank">View Document</a></dd>
                </div>
            @endif
        </dl>
    </div>

    <div class="form-actions">
        <a class="btn btn-secondary" href="{{ route('user.reservations') }}">Back to Reservations</a>
        @if ($canReview)
            <a class="btn btn-primary" href="{{ route('user.facilities.details', $facility->slug) }}#reviews">Write a Review</a>
        @endif
    </div>
@endsection
