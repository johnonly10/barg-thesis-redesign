{{-- One facility reservation in the customer's lists. --}}
<article class="wg-box record-card">
    <div class="record-card__head">
        <div>
            <h2>{{ $payment->availability->facility->name }}</h2>
            <p>Reservation No: {{ $payment->id }}</p>
        </div>
        <x-status-badge :status="$payment->status" />
    </div>

    <dl class="detail-list">
        <div><dt>Reservation Date</dt><dd>{{ $payment->created_at->format('M d, Y H:i') }}</dd></div>
        <div><dt>Last Updated</dt><dd>{{ $payment->updated_at->format('M d, Y H:i') }}</dd></div>
        @if ($payment->updated_by)
            <div><dt>Updated By</dt><dd>{{ $payment->updatedBy?->name }}</dd></div>
        @endif
        @if ($payment->availability->facilityAttribute)
            <div><dt>Room/Area</dt><dd>{{ $payment->availability->facilityAttribute->room_name ?? 'N/A' }}</dd></div>
        @endif
        <div><dt>Total Price</dt><dd class="amount">₱{{ number_format($payment->total_price, 2) }}</dd></div>
    </dl>

    <x-reservation-schedule :payment="$payment" />

    <div class="record-card__foot">
        <span></span>
        <a class="btn btn-outline-primary" href="{{ route('user.reservation_details', ['payment_id' => $payment->id]) }}">
            <i class="fas fa-eye" aria-hidden="true"></i> View Details
        </a>
    </div>
</article>
