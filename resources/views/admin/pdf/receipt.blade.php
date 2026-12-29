{{-- Receipt of an order for an 80 mm printer. --}}
@php
    $customer = $order->user;
    $peso = fn ($amount) => '₱' . number_format($amount, 2);
    $details = array_filter([
        'Receipt no.' => 'OR-' . str_pad($order->id, 6, '0', STR_PAD_LEFT),
        'Ordered' => $order->created_at->timezone('Asia/Manila')->format('M j, Y g:i A'),
        'Claimed' => $order->picked_up_date?->format('M j, Y'),
        'Status' => App\Support\Reports\ReportFormat::status($order->status),
        'Customer' => $customer->name ?? 'Deleted user',
        'Year' => $customer?->role === 'student' ? $customer->year_level : null,
        'Course' => $customer?->role === 'student' ? $customer->course?->name : null,
        'College' => $customer?->role === 'student' ? $customer->college?->name : null,
        'Position' => $customer?->role === 'employee' ? $customer->position?->name : null,
    ]);
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Order receipt {{ $order->id }}</title>
    <style>
        @page { margin: 14px 15px; }
        body { margin: 0; color: #111827; font-family: "DejaVu Sans", sans-serif; font-size: 7.5px; line-height: 1.4; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 1.5px 0; vertical-align: top; }
        .center { text-align: center; }
        .right { text-align: right; white-space: nowrap; }
        .muted { color: #4b5563; }
        .logos img { height: 32px; margin: 0 5px; }
        .name { margin-top: 3px; font-size: 9px; font-weight: bold; }
        h1 { margin: 9px 0 6px; padding: 5px 0; border-top: 1px solid #111827; border-bottom: 1px solid #111827; font-size: 10px; text-align: center; letter-spacing: 1px; }
        .label { width: 58px; color: #4b5563; }
        .block { margin-top: 6px; padding-top: 6px; border-top: 1px dashed #6b7280; }
        .item { font-weight: bold; }
        .total td { padding: 5px 0; border-top: 1px solid #111827; border-bottom: 1px solid #111827; font-size: 10px; font-weight: bold; }
        .thanks { margin-top: 10px; font-size: 8.5px; font-weight: bold; }
    </style>
</head>

<body>
    <div class="center">
        <div class="logos">
            <img src="{{ public_path('images/logo/print/cvsu-logo.png') }}" alt="">
            <img src="{{ public_path('images/logo/print/BaRG-logo.png') }}" alt="">
        </div>
        <div class="name">CAVITE STATE UNIVERSITY</div>
        <div class="muted">Don Severino delas Alas Campus, Indang, Cavite</div>
        <div>Business Affairs and Marketing Office</div>
    </div>

    <h1>ORDER RECEIPT</h1>

    <table>
        @foreach ($details as $label => $value)
            <tr>
                <td class="label">{{ $label }}</td>
                <td>{{ $value }}</td>
            </tr>
        @endforeach
    </table>

    <table class="block">
        @foreach ($orderItems as $item)
            <tr>
                <td class="item" colspan="2">{{ $item->product->name ?? 'Deleted product' }}{{ $item->variant ? " ({$item->variant->value})" : '' }}</td>
            </tr>
            <tr>
                <td class="muted">{{ $item->quantity }} × {{ $peso($item->price) }}</td>
                <td class="right">{{ $peso($item->price * $item->quantity) }}</td>
            </tr>
        @endforeach
        @foreach ($order->discounts as $discount)
            <tr>
                <td>{{ $discount->label }}</td>
                <td class="right">-{{ $peso($discount->amount) }}</td>
            </tr>
        @endforeach
        <tr class="total">
            <td>TOTAL</td>
            <td class="right">{{ $peso($orderItems->sum(fn ($item) => $item->price * $item->quantity) - $order->discounts->sum('amount')) }}</td>
        </tr>
        <tr>
            <td>Amount paid</td>
            <td class="right">{{ $peso($transaction->amount_paid) }}</td>
        </tr>
        <tr>
            <td>Change</td>
            <td class="right">{{ $peso($transaction->change) }}</td>
        </tr>
        <tr>
            <td>Payment</td>
            <td class="right">{{ ucfirst($transaction->status) }}</td>
        </tr>
    </table>

    <div class="block center">
        <div>Processed by {{ Auth::user()->name }}</div>
        <div class="muted">{{ Auth::user()->position?->name ?? 'Staff' }}</div>
        <div class="thanks">Thank you!</div>
        <div class="muted">Please keep this receipt for your records.</div>
        <div class="muted">Printed {{ now('Asia/Manila')->format('M j, Y g:i A') }}</div>
    </div>
</body>

</html>
