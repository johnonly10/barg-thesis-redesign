@extends('layouts.admin')

@section('content')
    @vite('resources/css/pages/admin/facilities/reservations/show.css')

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Reservation Details" :crumbs="['Reservation Details' => null]" />

            <div class="wg-box">
                <div class="d-flex justify-content-end">
                    <a class="btn btn-secondary" href="{{ route('admin.facilities.reservations') }}">Back to Reservation</a>
                </div>
                <div class="d-flex justify-content-start mt-2">
                    <div class="legend d-flex align-items-center gap-3 small text-body-secondary" aria-label="Legend">
                        <span class="d-inline-flex align-items-center gap-3">
                            <div title="Yellow - Pending" class="d-flex items-center gap-2">
                                <div class="box bg-warning"></div>
                                <p>Pending</p>
                            </div>
                            <div title="Yellow - Reserved" class="d-flex items-center gap-2">
                                <div class="box bg-primary"></div>
                                <p>Reserved</p>
                            </div>
                            <div title="Green - Completed" class="d-flex items-center gap-2">
                                <div class="box bg-success"></div>
                                <p>Completed</p>
                            </div>
                            <div title="Red - Canceled" class="d-flex items-center gap-2">
                                <div class="box bg-danger"></div>
                                <p>Canceled</p>
                            </div>
                        </span>
                    </div>
                </div>

                <!-- Responsive table wrapper -->
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <tbody>
                            <tr>
                                <th class="table-header" style="width: 20%;">Reservation No</th>
                                <td style="width: 30%;">{{ $reservation->id ?? 'Not Applicable' }}</td>
                                <th class="table-header" style="width: 20%;">Status</th>
                                <td style="width: 30%;">
                                    <span
                                        class="badge status-badge
                                            @if ($reservation->status === 'completed') bg-success
                                            @elseif ($reservation->status === 'pending') bg-warning
                                            @elseif ($reservation->status === 'canceled') bg-danger
                                            @elseif ($reservation->status === 'reserved') bg-primary
                                            @else bg-secondary @endif">
                                        {{ ucfirst($reservation->status) }}
                                    </span>
                                </td>
                            </tr>

                            <!-- Row 2: Facility Info -->
                            <tr>
                                <th class="table-header">Facility</th>
                                <td>{{ $reservation->availability->facility->name ?? 'Not Applicable' }}</td>
                                <th class="table-header">Type</th>
                                <td>
                                    <span
                                        class="badge status-badge text-dark
                            @if ($reservation->availability->facility->facility_type === 'individual') @elseif ($reservation->availability->facility->facility_type === 'whole_place')
                            @elseif ($reservation->availability->facility->facility_type === 'both')
                            @else @endif">
                                        {{ ucfirst($reservation->availability->facility->facility_type ?? 'Not Applicable') }}
                                    </span>
                                </td>
                            </tr>

                            <!-- Row 3: Date Info -->
                            <tr>
                                <th class="table-header">Reservation Date</th>
                                <td colspan="3">
                                    <x-date-ranges :payment="$reservation" badge />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="wg-box mt-5 table-responsive">
                <h5>User Information</h5>
                <table class="table table-striped table-bordered">
                    <tbody>
                        <tr>
                            <th>Name</th>
                            <td>{{ $reservation->user->name ?? 'Not Applicable' }}</td>
                            <th>Email</th>
                            <td>{{ $reservation->user->email ?? 'Not Applicable' }}</td>
                        </tr>
                        <tr>
                            <th>Phone</th>
                            <td>{{ $reservation->user->phone_number ?? '—' }}</td>
                            <th>Role</th>
                            <td>{{ ucfirst($reservation->user->role ?? '—') }}</td>
                        </tr>
                        <tr>
                            <th>College</th>
                            <td>{{ optional($reservation->user->college)->name ?? '—' }}</td>
                            <th>Course</th>
                            <td>{{ optional($reservation->user->course)->name ?? '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            @php
                $allAddons = $reservation->refundable_addon_transactions->merge(
                    $reservation->non_refundable_addon_transactions,
                );
            @endphp


            @if ($reservation->non_refundable_addon_transactions && $reservation->non_refundable_addon_transactions->isNotEmpty())
                <div class="wg-box mt-5 table-responsive">
                    <h5>User Add-ons (Non-Refundable)</h5>
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Add-on Name</th>
                                <th>Add-on Base Price</th>
                                <th>Billing Cycle</th>
                                <th>Date From</th>
                                <th>Date To</th>
                                <th>Quantity</th>
                                <th>Days</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                // Filter grouped addons to show only non-refundable ones
                                $nonRefundableGroupedAddons = collect();

                                if (isset($reservation->grouped_addons)) {
                                    // Get IDs of non-refundable addons
                                    $nonRefundableAddonIds = $reservation->non_refundable_addon_transactions
                                        ->pluck('addon.id')
                                        ->unique();

                                    // Filter grouped addons
                                    $nonRefundableGroupedAddons = $reservation->grouped_addons->filter(function (
                                        $row,
                                    ) use ($nonRefundableAddonIds, $reservation) {
                                        // Find the addon in non_refundable_addon_transactions that matches this row
                                        $matchingAddon = $reservation->non_refundable_addon_transactions->first(
                                            function ($tx) use ($row) {
                                                return $tx->addon &&
                                                    $tx->addon->name === $row->addon_name &&
                                                    $tx->addon->billing_cycle === $row->billing_cycle;
                                            },
                                        );

                                        return $matchingAddon !== null;
                                    });
                                }
                            @endphp

                            @forelse ($nonRefundableGroupedAddons as $row)
                                <tr>
                                    <td>{{ $row->addon_name }}</td>
                                    <td>₱{{ number_format($row->base_price, 2) }}</td>
                                    <td>{{ $row->billing_cycle_label }}</td>

                                    @if (!$row->is_contract)
                                        <td>{{ $row->date_from_fmt }}</td>
                                        <td>{{ $row->date_to_fmt }}</td>
                                    @else
                                        <td colspan="2" class="text-center text-muted">Contract-based</td>
                                    @endif

                                    <td>{{ $row->quantity ?? '—' }}</td>
                                    <td>{{ $row->days ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted">No non-refundable add-ons assigned to
                                        this user.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
            @if ($reservation->qualification_approvals && $reservation->qualification_approvals->count() > 0)
                <div class="wg-box mt-5">
                    <h4 class="fw-bold mb-4">Qualification Details</h4>

                    <div class="d-flex justify-content-start">
                        <div class="legend d-flex align-items-center gap-3 small text-body-secondary" aria-label="Legend">
                            <span class="d-inline-flex align-items-center gap-3">
                                <div title="Yellow - Pending" class="d-flex items-center gap-2">
                                    <div class="box bg-warning"></div>
                                    <p>Pending</p>
                                </div>
                                <div title="Green - Approved" class="d-flex items-center gap-2">
                                    <div class="box bg-success"></div>
                                    <p>Approved</p>
                                </div>
                                <div title="Red - Canceled" class="d-flex items-center gap-2">
                                    <div class="box bg-danger"></div>
                                    <p>Canceled</p>
                                </div>
                            </span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 20%;">Status</th>
                                    <th style="width: 30%;">File</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($reservation->qualification_approvals as $qualification)
                                    <tr>
                                        <td>
                                            {{-- <span class="badge status-badge qualification-status-badge"
                                                data-qualification-id="{{ $qualification->id }}"
                                                data-current-qualification-status="{{ $qualification->status }}">
                                                {{ ucfirst($qualification->status) }}
                                            </span> --}}
                                            <span
                                                class="badge status-badge qualification-status-badge
                @if ($qualification->status === 'approved') bg-success
                @elseif ($qualification->status === 'pending') bg-warning
                @elseif ($qualification->status === 'canceled') bg-danger
                @else bg-secondary @endif"
                                                data-qualification-id="{{ $qualification->id }}"
                                                data-current-qualification-status="{{ $qualification->status }}">
                                                {{ ucfirst($qualification->status) }}
                                            </span>
                                        </td>

                                        <!-- File -->
                                        <td>
                                            @if ($qualification->hasQualificationFile())
                                                <a href="{{ $qualification->qualification_url }}" target="_blank"
                                                    class="btn btn-info btn-lg text-white">
                                                    <i class="icon-download"></i> View File
                                                </a>
                                            @else
                                                <span class="text-muted">No file uploaded</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td colspan="2">
                                            <!-- Update Status Section -->
                                            <div class="mt-6">
                                                <h6 class="fw-semibold mb-3 mt-2">Update Status</h6>

                                                @if (in_array($qualification->status, ['approved', 'canceled']))
                                                    <div class="alert alert-info">
                                                        <i class="fas fa-lock"></i>
                                                        Status cannot be changed.
                                                    </div>
                                                @else
                                                    <form
                                                        class="qualification-status-form d-flex gap-3 align-items-center flex-wrap"
                                                        data-qualification-id="{{ $qualification->id }}"
                                                        data-current-status="{{ $qualification->status }}">
                                                        @csrf
                                                        @method('PATCH')

                                                        <select name="status" class="qualification-status-select"
                                                            style="max-width: 200px;">
                                                            <option value="{{ $qualification->status }}" selected>
                                                                {{ ucfirst($qualification->status) }} (Current)
                                                            </option>
                                                            @if ($qualification->status === 'pending')
                                                                <option value="approved">Approved</option>
                                                                <option value="canceled">Canceled</option>
                                                            @endif
                                                        </select>

                                                        <button type="submit"
                                                            class="tf-button w208 qualification-update-btn">
                                                            Update Status
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
            @if (isset($reservation->refundable_addon_payments) && $reservation->refundable_addon_payments->count() > 0)
                <div class="wg-box mt-5">
                    <h4 class="fw-bold mb-4">Refundable Addon Payments</h4>
                    <div class="d-flex justify-content-start">
                        <div class="legend d-flex align-items-center gap-3 small text-body-secondary" aria-label="Legend">
                            <span class="d-inline-flex align-items-center gap-3">
                                <div title="Yellow - Unpaid" class="d-flex items-center gap-2">
                                    <div class="box bg-warning"></div>
                                    <p>Unpaid</p>
                                </div>
                                <div title="Cyan - Downpayment" class="d-flex items-center gap-2">
                                    <div class="box bg-info"></div>
                                    <p>Downpayment</p>
                                </div>
                                <div title="Red - Forfeit" class="d-flex items-center gap-2">
                                    <div class="box bg-danger"></div>
                                    <p>Forfeit</p>
                                </div>
                                <div title="Gray - Refunded" class="d-flex items-center gap-2">
                                    <div class="box bg-secondary"></div>
                                    <p>Refunded</p>
                                </div>
                            </span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 30%;">Add-on Name</th>
                                    <th style="width: 25%;">Price</th>
                                    <th style="width: 20%;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($reservation->refundable_addon_payments as $addonPayment)
                                    @php
                                        $currentDownpayment = $addonPayment->downpayment_amount ?? 0;
                                        $remainingBalance = $addonPayment->total - $currentDownpayment;
                                        $isLocked = in_array($addonPayment->status, ['forfeit', 'refunded']);
                                    @endphp
                                    <tr>
                                        {{-- Addon name --}}
                                        <td><strong>{{ $addonPayment->addon->name ?? 'N/A' }}</strong></td>

                                        {{-- Price --}}
                                        <td>&#8369;{{ number_format($addonPayment->total, 2) }}</td>

                                        {{-- Status --}}
                                        <td>
                                            <span
                                                class="badge status-badge text-white
                                    @if ($addonPayment->status === 'paid') bg-success
                                    @elseif ($addonPayment->status === 'downpayment') bg-info
                                    @elseif ($addonPayment->status === 'unpaid') bg-warning text-dark
                                    @elseif ($addonPayment->status === 'forfeit') bg-danger
                                    @elseif ($addonPayment->status === 'refunded') bg-secondary
                                    @else bg-secondary @endif">
                                                {{ ucfirst($addonPayment->status) }}
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td colspan="3">
                                            <!-- Update Status Section -->
                                            <div class="mt-6">
                                                <h6 class="fw-semibold mb-3 mt-2">Update Payment Status</h6>

                                                @if ($isLocked)
                                                    <div class="alert alert-info">
                                                        <i class="fas fa-lock"></i>
                                                        Status is locked and cannot be changed.
                                                    </div>
                                                @endif

                                                <form
                                                    action="{{ route('admin.addon-payments.update', $addonPayment->id) }}"
                                                    method="POST" class="addon-payment-form"
                                                    data-addon-payment-id="{{ $addonPayment->id }}"
                                                    data-current-downpayment="{{ $currentDownpayment }}"
                                                    data-remaining-balance="{{ $remainingBalance }}"
                                                    data-total="{{ $addonPayment->total }}">
                                                    @csrf
                                                    @method('PUT')

                                                    <!-- Status Dropdown -->
                                                    <div class="d-flex gap-3 align-items-center flex-wrap mb-4">
                                                        <select name="status" class="addon-status-select"
                                                            data-addon-payment-id="{{ $addonPayment->id }}"
                                                            data-current-status="{{ $addonPayment->status }}"
                                                            style="max-width: 200px;" {{ $isLocked ? 'disabled' : '' }}>

                                                            @if ($addonPayment->status === 'unpaid')
                                                                {{-- Unpaid can transition to: downpayment or paid --}}
                                                                <option value="unpaid" selected>Unpaid</option>
                                                                <option value="downpayment">Downpayment</option>
                                                                <option value="paid">Paid</option>
                                                            @elseif ($addonPayment->status === 'downpayment')
                                                                {{-- Downpayment can transition to: forfeit or paid --}}
                                                                <option value="downpayment" selected>Downpayment</option>
                                                                <option value="forfeit">Forfeit</option>
                                                                <option value="paid">Paid</option>
                                                            @elseif ($addonPayment->status === 'paid')
                                                                {{-- Paid can transition to: refunded or forfeit --}}
                                                                <option value="paid" selected>Paid</option>
                                                                <option value="refunded">Refunded</option>
                                                                <option value="forfeit">Forfeit</option>
                                                            @elseif ($addonPayment->status === 'forfeit')
                                                                {{-- Forfeit is locked --}}
                                                                <option value="forfeit" selected>Forfeit</option>
                                                            @elseif ($addonPayment->status === 'refunded')
                                                                {{-- Refunded is locked --}}
                                                                <option value="refunded" selected>Refunded</option>
                                                            @endif
                                                        </select>
                                                        <button type="submit" class="tf-button w208 addon-update-btn"
                                                            {{ $isLocked ? 'disabled' : '' }}>
                                                            Update Payment
                                                        </button>
                                                    </div>

                                                    <!-- Current Payment Info -->
                                                    @if ($currentDownpayment > 0)
                                                        <div class="alert alert-warning mb-3">
                                                            <i class="fas fa-info-circle"></i>
                                                            <strong>Already Paid:</strong>
                                                            &#8369;{{ number_format($currentDownpayment, 2) }}
                                                        </div>
                                                    @endif

                                                    <!-- Downpayment and Remaining Balance (Hidden for forfeit) -->
                                                    <div class="payment-details-section"
                                                        data-addon-payment-id="{{ $addonPayment->id }}"
                                                        style="{{ $addonPayment->status === 'forfeit' ? 'display: none;' : '' }}">
                                                        <div class="row mb-3">
                                                            <div class="col-md-6">
                                                                <label class="form-label fw-semibold">Payment
                                                                    Received</label>
                                                                <div class="input-group">
                                                                    <span class="input-group-text">&#8369;</span>
                                                                    <input type="number" name="payment_received"
                                                                        class="form-control payment-received-input"
                                                                        data-addon-payment-id="{{ $addonPayment->id }}"
                                                                        data-total="{{ $addonPayment->total }}"
                                                                        data-current-downpayment="{{ $currentDownpayment }}"
                                                                        data-remaining-balance="{{ $remainingBalance }}"
                                                                        value="0" min="0" step="0.01"
                                                                        {{ $addonPayment->status !== 'downpayment' ? 'readonly' : '' }}>
                                                                </div>
                                                                <div class="invalid-feedback-custom"
                                                                    data-addon-payment-id="{{ $addonPayment->id }}"
                                                                    style="display: none; color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <label class="form-label fw-semibold">Remaining
                                                                    Balance</label>
                                                                <div class="input-group">
                                                                    <span class="input-group-text">&#8369;</span>
                                                                    <input type="text"
                                                                        class="form-control remaining-balance-display remaining-balance-display-{{ $addonPayment->id }}"
                                                                        data-addon-payment-id="{{ $addonPayment->id }}"
                                                                        value="{{ number_format($remainingBalance, 2) }}"
                                                                        readonly>
                                                                </div>
                                                                <small class="text-muted">Current:
                                                                    &#8369;{{ number_format($remainingBalance, 2) }}</small>
                                                            </div>
                                                        </div>

                                                        <!-- Change Display (only shows when payment exceeds remaining balance) -->
                                                        <div class="change-display"
                                                            data-addon-payment-id="{{ $addonPayment->id }}"
                                                            style="display: none;">
                                                            <div
                                                                class="alert alert-success d-flex justify-content-between align-items-center">
                                                                <span class="fw-semibold">Change to Return:</span>
                                                                <span class="fs-5 fw-bold change-amount"
                                                                    data-addon-payment-id="{{ $addonPayment->id }}">
                                                                    &#8369;0.00
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Total Price Display -->
                                                    <div
                                                        class="alert alert-info d-flex justify-content-between align-items-center">
                                                        <span class="fw-semibold">Total Price:</span>
                                                        <span
                                                            class="fs-5 fw-bold">&#8369;{{ number_format($addonPayment->total, 2) }}</span>
                                                    </div>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>


            @endif


            {{-- <div class="wg-box mt-5 table-responsive">
                <h5>Transaction Details</h5>
                <table class="table table-striped table-bordered table-transaction">
                    <tbody>
                        <tr>
                            <th>Total Price</th>
                            <td>&#8369;{{ number_format($reservation->total_price, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div> --}}

            {{-- Transaction Details Section with Total Calculation --}}
            <div class="wg-box mt-5 table-responsive">
                <h5 class="mb-3">Transaction Details</h5>

                @php
                    // Calculate total addon payments
                    $totalAddonPayments = 0;
                    if (
                        isset($reservation->refundable_addon_payments) &&
                        $reservation->refundable_addon_payments->count() > 0
                    ) {
                        $totalAddonPayments = $reservation->refundable_addon_payments->sum('total');
                    }

                    // Grand total = reservation total + addon payments total
                    $grandTotal = ($reservation->total_price ?? 0) + $totalAddonPayments;
                @endphp

                <table class="table table-bordered table-striped table-transaction mb-0">
                    <tbody>
                        {{-- DISCOUNT SECTION --}}
                        @if ($reservation->discount_amount && $reservation->discount_amount > 0)
                            <tr>
                                <th>Discount Type</th>
                                <td>
                                    <span class="badge bg-success">
                                        {{ $reservation->discount_percent ? number_format($reservation->discount_percent, 0) . '%' : '' }}
                                        Discount
                                    </span>

                                    @if ($reservation->discount_applies_to)
                                        <small class="text-muted d-block mt-1">
                                            Applies to:
                                            <strong>{{ ucfirst(str_replace('_', ' ', $reservation->discount_applies_to)) }}</strong>
                                        </small>
                                    @endif
                                </td>
                            </tr>

                            @if ($reservation->discount_proof_path)
                                <tr>
                                    <th>Discount Proof</th>
                                    <td>
                                        <a href="{{ asset('storage/' . $reservation->discount_proof_path) }}"
                                            target="_blank" class="btn btn-info btn-lg text-white">
                                            <i class="icon-download"></i> View Proof
                                        </a>
                                    </td>
                                </tr>
                            @endif
                        @endif

                        {{-- Reservation Base Total --}}
                        <tr>
                            <th>Reservation Price</th>
                            <td class="fw-semibold">
                                ₱{{ number_format($reservation->total_price ?? 0, 2) }}
                            </td>
                        </tr>

                        {{-- Addon Payments Total (if any) --}}
                        @if ($totalAddonPayments > 0)
                            <tr>
                                <th>Refundable Total</th>
                                <td class="fw-semibold">
                                    ₱{{ number_format($totalAddonPayments, 2) }}
                                </td>
                            </tr>
                        @endif

                        {{-- Grand Total --}}
                        <tr class="table-primary">
                            <th class="fw-bold fs-5">Total Amount</th>
                            <td class="fw-bold fs-5">
                                ₱{{ number_format($grandTotal, 2) }}
                            </td>
                        </tr>

                        {{-- Updated By --}}
                        @if ($reservation->updatedBy)
                            <tr>
                                <th>Last Updated By</th>
                                <td>
                                    {{ $reservation->updatedBy->name ?? 'System' }}
                                    <br>
                                    <small>
                                        {{ $reservation->updated_at->timezone('Asia/Manila')->format('Y-m-d h:i A') }}
                                    </small>
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>



            @if ($reservation->price_discounts && $reservation->price_discounts->count() > 0)
                <div class="wg-box mt-5">
                    <h4 class="fw-bold mb-4">Discount Proofs</h4>

                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 100%;">File</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($reservation->price_discounts as $pd)
                                    <tr>
                                        <td>
                                            @if ($pd->discount_proof_path)
                                                <a href="{{ asset('storage/' . $pd->discount_proof_path) }}"
                                                    target="_blank" class="btn btn-info btn-lg text-white">
                                                    <i class="icon-download"></i> View Document
                                                </a>
                                            @else
                                                <span class="text-muted">No file uploaded</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @php
                $statusTransitions = [
                    'pending' => ['reserved', 'completed', 'canceled'],
                    'reserved' => ['completed', 'canceled'],
                    'completed' => ['canceled'],
                    'canceled' => [],
                ];
                $qualificationStatus = 'pending';
                $canUpdateReservation = false;
                $availableStatuses = [];

                if ($reservation->qualification_approvals && $reservation->qualification_approvals->count() > 0) {
                    $qualification = $reservation->qualification_approvals->first();
                    $qualificationStatus = $qualification->status;

                    if ($qualificationStatus === 'approved') {
                        $canUpdateReservation = true;
                        // Use the current reservation status to get valid transitions
                        $availableStatuses = $statusTransitions[$reservation->status] ?? [];
                    } elseif ($qualificationStatus === 'canceled') {
                        $canUpdateReservation = true;
                        $availableStatuses = ['canceled'];
                    }
                } else {
                    // No qualification required - allow normal transitions
                    $canUpdateReservation = true;
                    $availableStatuses = $statusTransitions[$reservation->status] ?? [];
                }

                if (in_array($reservation->status, ['completed', 'canceled'])) {
                    $availableStatuses = [];
                    $canUpdateReservation = false;
                }
            @endphp

            <div class="wg-box mt-5">
                <h5>Update Reservation Status</h5>
                {{--
                @if ($qualificationStatus === 'pending' && $reservation->qualification_approvals && $reservation->qualification_approvals->count() > 0)
                    <div class="alert alert-info mb-3" id="reservation-status-alert">
                        <i class="fas fa-info-circle"></i>
                        <strong>Action Required:</strong> User qualification must be approved before reservation status can
                        be updated.
                        <br><small class="text-muted">Current qualification status: <strong>Pending Review</strong></small>
                    </div>
                @elseif(
                    $qualificationStatus === 'canceled' &&
                        $reservation->qualification_approvals &&
                        $reservation->qualification_approvals->count() > 0)
                    <div class="alert alert-warning mb-3" id="reservation-status-alert">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Note:</strong> User qualification was canceled. Only cancellation is allowed.
                    </div>
                @elseif(
                    $qualificationStatus === 'approved' &&
                        $reservation->qualification_approvals &&
                        $reservation->qualification_approvals->count() > 0)
                    <div class="alert alert-success mb-3" id="reservation-status-alert">
                        <i class="fas fa-check-circle"></i>
                        <strong>Qualification Approved:</strong>
                        @if ($reservation->status === 'pending')
                            Pending reservations can be changed to: Reserved, Completed, or Canceled.
                        @elseif($reservation->status === 'reserved')
                            Reserved reservations can be changed to: Completed or Canceled.
                        @elseif($reservation->status === 'completed')
                            Completed reservations can only be changed to: Canceled.
                        @else
                            Status transitions are now available.
                        @endif
                    </div>
                @elseif(in_array($reservation->status, ['completed', 'canceled']))
                    <div class="alert alert-secondary mb-3" id="reservation-status-alert">
                        <i class="fas fa-lock"></i>
                        <strong>Status Final:</strong> {{ ucfirst($reservation->status) }} reservations cannot be changed.
                    </div>
                @endif --}}

                @if ($reservation->status === 'canceled')
                    <div class="alert alert-danger mb-3" id="reservation-status-alert">
                        <i class="fas fa-exclamation-circle"></i>
                        <strong>Reservation Canceled:</strong> This reservation has been canceled and cannot be changed.
                        @if ($reservation->refundable_addon_payments && $reservation->refundable_addon_payments->contains('status', 'forfeit'))
                            <br><small class="text-muted">Reason: Addon payment was marked as forfeit.</small>
                        @endif
                    </div>
                @elseif ($reservation->status === 'completed')
                    <div class="alert alert-secondary mb-3" id="reservation-status-alert">
                        <i class="fas fa-lock"></i>
                        <strong>Status Final:</strong> Completed reservations can only be changed to Canceled.
                    </div>
                @elseif(
                    $qualificationStatus === 'pending' &&
                        $reservation->qualification_approvals &&
                        $reservation->qualification_approvals->count() > 0)
                    <div class="alert alert-info mb-3" id="reservation-status-alert">
                        <i class="fas fa-info-circle"></i>
                        <strong>Action Required:</strong> User qualification must be approved before reservation status can
                        be updated.
                        <br><small class="text-muted">Current qualification status: <strong>Pending Review</strong></small>
                    </div>
                @elseif(
                    $qualificationStatus === 'canceled' &&
                        $reservation->qualification_approvals &&
                        $reservation->qualification_approvals->count() > 0)
                    <div class="alert alert-warning mb-3" id="reservation-status-alert">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Note:</strong> User qualification was canceled. Only cancellation is allowed.
                    </div>
                @elseif(
                    $qualificationStatus === 'approved' &&
                        $reservation->qualification_approvals &&
                        $reservation->qualification_approvals->count() > 0)
                    <div class="alert alert-success mb-3" id="reservation-status-alert">
                        <i class="fas fa-check-circle"></i>
                        <strong>Qualification Approved:</strong>
                        @if ($reservation->status === 'pending')
                            Pending reservations can be changed to: Reserved, Completed, or Canceled.
                        @elseif($reservation->status === 'reserved')
                            Reserved reservations can be changed to: Completed or Canceled.
                        @elseif($reservation->status === 'completed')
                            Completed reservations can only be changed to: Canceled.
                        @else
                            Status transitions are now available.
                        @endif
                    </div>
                @endif


                <form id="statusUpdateForm" action="{{ route('admin.facilities.reservations.update', $reservation) }}"
                    method="POST">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" id="initialStatus" value="{{ $reservation->status }}">
                    <input type="hidden" id="initialQualificationStatus" value="{{ $qualificationStatus }}">
                    <div class="row">
                        <div class="col-md-3 mt-2 mb-4">
                            <div class="select">
                                <select name="status" id="status" class=""
                                    data-current-status="{{ $reservation->status }}" @disabled(!$canUpdateReservation || empty($availableStatuses))>

                                    @if ($canUpdateReservation && count($availableStatuses) > 0)
                                        <!-- Current status as first option -->
                                        <option value="{{ $reservation->status }}" selected>
                                            {{ ucfirst($reservation->status) }} (Current)
                                        </option>

                                        <!-- Available transition statuses -->
                                        @foreach ($availableStatuses as $status)
                                            @if ($status !== $reservation->status)
                                                <option value="{{ $status }}">
                                                    {{ ucfirst($status) }}
                                                </option>
                                            @endif
                                        @endforeach
                                        {{-- @else
                                        <!-- Final status or restricted -->
                                        <option value="{{ $reservation->status }}" selected>
                                            @if (!$canUpdateReservation && $qualificationStatus === 'pending')
                                                Awaiting qualification approval
                                            @elseif (empty($availableStatuses))
                                                {{ ucfirst($reservation->status) }} (Final)
                                            @else
                                                No options available
                                            @endif
                                        </option>
                                    @endif --}}
                                    @else
                                        <!-- Final status or restricted -->
                                        <option value="{{ $reservation->status }}" selected>
                                            @if ($reservation->status === 'canceled')
                                                Canceled (Final)
                                            @elseif ($reservation->status === 'completed')
                                                {{ ucfirst($reservation->status) }} (Final)
                                            @elseif (!$canUpdateReservation && $qualificationStatus === 'pending')
                                                Awaiting qualification approval
                                            @elseif (empty($availableStatuses))
                                                {{ ucfirst($reservation->status) }} (Final)
                                            @else
                                                No options available
                                            @endif
                                        </option>
                                    @endif
                                </select>
                            </div>
                        </div>
                        {{-- <div class="col-md-3">
                            <button type="submit" class="btn btn-primary tf-button w208" id="submit-button"
                                @disabled(!$canUpdateReservation || empty($availableStatuses))>
                                @if (!$canUpdateReservation && $qualificationStatus === 'pending')
                                    Awaiting Approval
                                @elseif (empty($availableStatuses))
                                    Cannot Change
                                @else
                                    Update Status
                                @endif
                            </button>
                        </div> --}}
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary tf-button w208" id="submit-button"
                                @disabled(!$canUpdateReservation || empty($availableStatuses))>
                                @if ($reservation->status === 'canceled')
                                    Cannot Change
                                @elseif (!$canUpdateReservation && $qualificationStatus === 'pending')
                                    Awaiting Approval
                                @elseif (empty($availableStatuses))
                                    Cannot Change
                                @else
                                    Update Status
                                @endif
                            </button>
                        </div>

                    </div>
                </form>
            </div>

            @if ($reservation->status === 'canceled' && $reservation->cancellation_reason)
                <div class="wg-box mt-5">
                    <h5 class="text-danger">Cancellation Information</h5>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <tbody>
                                <tr>
                                    <th style="width: 20%;">Canceled At</th>
                                    <td style="width: 30%;">
                                        {{ $reservation->canceled_at ? \Carbon\Carbon::parse($reservation->canceled_at)->format('M d, Y h:i A') : 'N/A' }}
                                    </td>
                                    <th style="width: 20%;">Canceled By</th>
                                    <td style="width: 30%;">
                                        {{ $reservation->updatedBy ? $reservation->updatedBy->name : 'System' }}
                                    </td>
                                </tr>
                                <tr>
                                    <th>Cancellation Reason</th>
                                    <td colspan="3">
                                        <div class=" mb-0">
                                            {{ $reservation->cancellation_reason }}
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Cancellation Reason Modal -->
    <div class="modal fade" id="cancelReasonModal" tabindex="-1" aria-labelledby="cancelReasonModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="cancelReasonModalLabel">Provide Cancellation Reason</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="cancellation_reason" class="form-label">
                            Reason for Cancellation <span class="text-danger">*</span>
                        </label>
                        <textarea name="cancellation_reason" id="cancellation_reason" class="form-control" rows="4"
                            placeholder="Please provide a reason for canceling this reservation..." required maxlength="500"></textarea>
                        <div class="form-text">Maximum 500 characters</div>
                        <div class="invalid-feedback" id="cancellation-error"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-danger" id="confirmCancelBtn">Confirm
                        Cancellation</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @pageData([
        'reservationQualificationApprovalsReservation' => ($reservation->qualification_approvals && $reservation->qualification_approvals->count() > 0 ? 'true' : 'false') === 'true',
    ])
    @vite('resources/js/pages/admin/facilities/reservations/show.js')
@endpush
