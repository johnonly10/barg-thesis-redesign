{{-- Coloured label of an order, reservation or payment status. --}}
@props(['status', 'label' => null])

@php
    $tone = match ($status) {
        'pending', 'unpaid', 'downpayment', 'maintenance' => 'warning',
        'reserved' => 'primary',
        'pickedup', 'completed', 'paid', 'approved', 'available' => 'success',
        'canceled', 'forfeit', 'rejected' => 'danger',
        'refunded' => 'info',
        default => 'secondary',
    };
    $label ??= ['pickedup' => 'Picked Up', 'maintenance' => 'Under maintenance'][$status] ?? ucfirst(str_replace('_', ' ', $status));
@endphp

<span {{ $attributes->class("badge bg-$tone") }}>{{ $label }}</span>
