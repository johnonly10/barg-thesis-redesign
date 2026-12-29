@extends('layouts.admin')

@section('content')
<div class="container-fluid py-4">
    <x-admin.page-header title="Billing Statement" :crumbs="['Statements' => route('admin.report-statements'), 'Billing Statement' => null]" />

    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-body">
                    <!-- Order Information -->
                    <div class="card mb-4">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Order Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            {{-- <th class="text-center fs-5">Order No</th> --}}
                                            <th class="text-center fs-5">Name</th>
                                            <th class="text-center fs-5">Email</th>
                                            <th class="text-center fs-5">Phone</th>
                                            {{-- <th class="text-center fs-5">Reservation Date</th> --}}
                                            <th class="text-center fs-5">Status</th>
                                            {{-- <th class="text-center fs-5">Order Date</th> --}}
                                            <th class="text-center fs-5">Total Items</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            {{-- <td class="text-center fs-5">{{ $order->id }}</td> --}}
                                            <td class="text-center fs-5">{{ $order->user->name }}</td>
                                            <td class="text-center fs-5">{{ $order->user->email }}</td>
                                            <td class="text-center fs-5">{{ $order->user->phone_number }}</td>
                                            {{-- <td class="text-center fs-5">{{ $order->reservation_date }}</td> --}}
                                            <td class="text-center">
                                                @if ($order->status == 'pickedup')
                                                    <span class="badge bg-success fs-5">Picked Up</span>
                                                @elseif($order->status == 'canceled')
                                                    <span class="badge bg-danger fs-5">Canceled</span>
                                                @else
                                                    <span class="badge bg-warning fs-5">Reserved</span>
                                                @endif
                                            </td>
                                            {{-- <td class="text-center fs-5">{{ $order->created_at->format('F d, Y') }}</td> --}}
                                            <td class="text-center fs-5">{{ $order->orderItems->count() }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Order Items -->
                    <div class="card mb-4">
                        <div class="card-header bg-light d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Order Items</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center fs-5">Product Name</th>
                                            <th class="text-center fs-5">Quantity</th>
                                            <th class="text-center fs-5">Price</th>
                                            <th class="text-center fs-5">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($order->orderItems as $item)
                                            <tr>
                                                <td class="text-center fs-5">{{ $item->product->name }}</td>
                                                <td class="text-center fs-5">{{ $item->quantity }}</td>
                                                <td class="text-center fs-5">₱{{ number_format($item->price, 2) }}</td>
                                                <td class="text-center fs-5">₱{{ number_format($item->price * $item->quantity, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Order Summary -->
                    <div class="card">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Order Summary</h5>
                        </div>
                        <div class="card-body">
                            <div class="row justify-content-end">
                                <div class="col-md-4">
                                    <div class="table-responsive">
                                        <table class="table table-borderless">
                                            <tbody>
                                                {{-- <tr>
                                                    <td class="text-end fs-5"><strong>Subtotal:</strong></td>
                                                    <td class="text-end fs-5">${{ number_format($order->subtotal, 2) }}</td>
                                                </tr> --}}
                                                @foreach ($order->discounts as $discount)
                                                    <tr>
                                                        <td class="text-end fs-5">{{ $discount->label }}:</td>
                                                        <td class="text-end fs-5">-₱{{ number_format($discount->amount, 2) }}</td>
                                                    </tr>
                                                @endforeach
                                                <tr>
                                                    <td class="text-end fs-4"><strong>Total:</strong></td>
                                                    <td class="text-end fs-4">₱{{ number_format($order->total, 2) }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')

    @vite('resources/css/pages/admin/reports/billing-statement.css')
@endpush