@extends('layouts.admin')

@section('content')
    <div class="main-content-wrap">
        <x-admin.page-header title="Sales Report" :crumbs="['Sales Reports' => null]" />

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-0 py-3">
                <div class="d-flex align-items-center">
                    <h6 class="mb-0 fw-semibold text-gray-800">Filter Options</h6>
                </div>
            </div>
            <div class="card-body p-4">
                <form method="GET" action="{{ route('admin.report-statements') }}" id="filterForm">
                    <div class="row g-3 align-items-end">
                        <div class="col-lg-2 col-md-6">
                            <label for="start_date" class="form-label text-gray-700 fw-medium mb-2">From Date</label>
                            <input type="date" class="form-control form-control-lg border-gray-300" id="start_date"
                                name="start_date" value="{{ request('start_date') }}" style="border-radius: 8px;">
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label for="end_date" class="form-label text-gray-700 fw-medium mb-2">To Date</label>
                            <input type="date" class="form-control form-control-lg border-gray-300" id="end_date"
                                name="end_date" value="{{ request('end_date') }}" style="border-radius: 8px;">
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label for="category" class="form-label text-gray-700 fw-medium mb-2">Category</label>
                            <select class="form-control form-control-lg border-gray-300" id="category" name="category"
                                style="border-radius: 8px;">
                                <option value="">All Categories</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}"
                                        {{ request('category') == $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label for="status" class="form-label text-gray-700 fw-medium mb-2">Status</label>
                            <select class="form-control form-control-lg border-gray-300" id="status" name="status"
                                style="border-radius: 8px;">
                                <option value="">All Status</option>
                                <option value="reserved" {{ request('status') == 'reserved' ? 'selected' : '' }}>Reserved
                                </option>
                                <option value="pickedup" {{ request('status') == 'pickedup' ? 'selected' : '' }}>Picked Up
                                </option>
                                <option value="canceled" {{ request('status') == 'canceled' ? 'selected' : '' }}>Canceled
                                </option>
                            </select>
                        </div>

                        <div class="col-lg-4 col-md-6 d-flex align-items-end gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter me-1"></i>Filter
                            </button>
                            <a href="{{ route('admin.report-statements') }}"
                                class="btn btn-outline-secondary btn-lg px-4 fw-medium" style="border-radius: 8px;">
                                <i class="fas fa-refresh me-2"></i>Reset
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 py-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <div>
                            <h6 class="mb-0 fw-semibold text-gray-800">Sales Report</h6>
                            <small class="text-muted">Order items and transactions</small>
                        </div>
                    </div>
                    <form action="{{ route('admin.report-statements.download') }}" method="POST" target="_blank">
                        @csrf
                        <input type="hidden" name="start_date" value="{{ request('start_date') }}">
                        <input type="hidden" name="end_date" value="{{ request('end_date') }}">
                        <input type="hidden" name="category" value="{{ request('category') }}">
                        <input type="hidden" name="status" value="{{ request('status') }}">
                        <input type="hidden" name="search" value="{{ request('search') }}">

                        <button type="submit" class="btn btn-outline-dark fs-5 py-3 px-4 w-auto"
                            style="border-radius: 8px;">
                            <i class="fas fa-file-pdf me-1"></i>PRINT
                        </button>
                    </form>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="px-4 pt-3">
                    <div class="d-flex flex-wrap align-items-center gap-2 small">
                        <span class="fw-semibold text-gray-700">Status:</span>
                        <span class="badge badge-reserved">Reserved</span>
                        <span class="badge badge-completed">Picked Up</span>
                        <span class="badge badge-canceled">Canceled</span>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="dataTable" width="100%" cellspacing="0">
                        <thead class="table-light">
                            <tr>
                                <th class="border-0 fw-semibold text-gray-700 py-3 px-4">Name</th>
                                <th class="border-0 fw-semibold text-gray-700 py-3 px-4">Product/Variant</th>
                                <th class="border-0 fw-semibold text-gray-700 py-3 px-4 text-center">Quantity</th>
                                <th class="border-0 fw-semibold text-gray-700 py-3 px-4 text-center">Status</th>
                                <th class="border-0 fw-semibold text-gray-700 py-3 px-4 text-center">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($orders as $order)
                                @foreach ($order->orderItems as $item)
                                    <tr class="border-bottom">
                                        <td class="py-4 px-4" data-label="Customer">
                                            <div class="customer-info">
                                                <span class="customer-name">{{ $order->user->name }}</span>
                                                <span class="customer-email">{{ $order->user->email }}</span>
                                            </div>
                                        </td>
                                        <td class="py-4 px-4" data-label="Product">
                                            <div class="product-info">
                                                <span class="product-name">{{ $item->product->name }}</span>
                                                @if ($item->variant)
                                                    <span class="variant-info">Variant: {{ $item->variant->value }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="py-4 px-4 text-center quantity-cell" data-label="Quantity">
                                            <div class="fw-bold text-gray-800" style="font-size: 1.5rem;">
                                                {{ $item->quantity }}
                                            </div>
                                        </td>
                                        <td class="py-4 px-4 text-center status-cell" data-label="Status">
                                            @php
                                                $statusColors = [
                                                    'reserved' => 'badge-reserved',
                                                    'pickedup' => 'badge-completed',
                                                    'canceled' => 'badge-canceled',
                                                ];
                                                $badgeClass = $statusColors[$order->status] ?? 'badge-secondary';
                                            @endphp
                                            <span class="badge {{ $badgeClass }}">
                                                {{ ucfirst($order->status) }}
                                            </span>
                                        </td>
                                        <td class="py-4 px-4 text-center amount-cell" data-label="Amount">
                                            <div class="amount-details">
                                                <span class="total-amount">
                                                    ₱{{ number_format($item->price * $item->quantity, 2) }}</span>
                                                <span class="unit-price">
                                                    ₱{{ number_format($item->price, 2) }} each</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <div class="d-flex flex-column align-items-center">
                                            <div class="bg-gray-100 rounded-circle d-flex align-items-center justify-content-center mb-3"
                                                style="width: 60px; height: 60px;">
                                                <i class="fas fa-file-alt text-gray-400" style="font-size: 1.5rem;"></i>
                                            </div>
                                            <h6 class="text-gray-600 mb-1" style="font-size: 1.5rem;">No Records Found
                                            </h6>
                                            <p class="text-gray-500 mb-0 small" style="font-size: 1.25rem;">No billing
                                                statements match your current filters</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                        @if ($orders->count() > 0)
                            <tfoot>
                                @if ($discountTotal > 0)
                                    <tr class="border-top">
                                        <td class="py-4 px-4 text-start">Bundles and coupons:</td>
                                        <td colspan="3"></td>
                                        <td class="py-4 px-4 text-center">-₱{{ number_format($discountTotal, 2) }}</td>
                                    </tr>
                                @endif
                                <tr class="border-top">
                                    <td class="py-4 px-4 text-start fw-bold text-gray-700" style="font-size: 1.5rem;">
                                        Grand Total:
                                    </td>
                                    <td colspan="3"></td>
                                    <td class="py-4 px-4 text-start fw-bold text-success text-center"
                                        style="font-size: 1.5rem;">
                                        ₱{{ number_format($grandTotal, 2) }}
                                    </td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/admin/reports/billing-statements.css')
@endpush
