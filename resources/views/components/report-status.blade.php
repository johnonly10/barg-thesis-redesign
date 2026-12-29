{{-- Coloured status of a report row, with the same words as in the PDF. --}}
@props(['status'])

@php($tone = ['instock' => 'success', 'reorder' => 'warning', 'outofstock' => 'danger'][$status] ?? null)

@if ($tone)
    <span class="badge bg-{{ $tone }}">{{ App\Support\Reports\ReportFormat::status($status) }}</span>
@else
    <x-status-badge :status="$status" :label="App\Support\Reports\ReportFormat::status($status)" />
@endif
