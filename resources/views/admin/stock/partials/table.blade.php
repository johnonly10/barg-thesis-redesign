{{-- Rows of the stock history. $showProduct is false on the page of one product. --}}
@php($showProduct = $showProduct ?? true)

<table class="table">
    <thead>
        <tr>
            <th>Date</th>
            <th>{{ $showProduct ? 'Item' : 'Variant' }}</th>
            <th>Type</th>
            <th class="num">Change</th>
            <th class="num">Before</th>
            <th class="num">After</th>
            <th>Reason</th>
            <th>By</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($movements as $movement)
            <tr>
                <td class="text-nowrap">{{ App\Support\Reports\ReportFormat::value($movement->created_at, 'datetime') }}</td>
                <td>
                    @if ($showProduct && $movement->product)
                        <a href="{{ route('admin.products.show', $movement->product_id) }}">{{ $movement->itemName() }}</a>
                    @else
                        {{ $movement->variant->value ?? '—' }}
                    @endif
                </td>
                <td><span class="badge bg-{{ App\Models\StockMovement::TONES[$movement->type] ?? 'secondary' }}">{{ $movement->typeLabel() }}</span></td>
                <td class="num"><span class="{{ $movement->change > 0 ? 'change-up' : 'change-down' }}">{{ $movement->change > 0 ? '+' : '' }}{{ number_format($movement->change) }}</span></td>
                <td class="num">{{ number_format($movement->quantity_before) }}</td>
                <td class="num">{{ number_format($movement->quantity_after) }}</td>
                <td>
                    {{ $movement->reason ?: '—' }}
                    @if ($movement->order_id)
                        <a href="{{ route('admin.order.details', ['order_id' => $movement->order_id]) }}">{{ $movement->reference }}</a>
                    @elseif ($movement->reference)
                        <span class="note-text">{{ $movement->reference }}</span>
                    @endif
                </td>
                <td>{{ $movement->user->name ?? 'System' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="8"><x-empty-state title="No stock movements" icon="icon-package" text="Every change of the stock will be listed here." /></td>
            </tr>
        @endforelse
    </tbody>
</table>
