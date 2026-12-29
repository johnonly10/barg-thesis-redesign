<?php

namespace App\Services\Admin;

use App\Models\Product;
use App\Support\Reports\DateRange;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Stock, sales and history of one product for its details page.
 */
class ProductInsightService
{
    public function __construct(private InventoryService $inventory) {}

    public function data(Product $product): array
    {
        $sold = $this->inventory->salesByProduct()->get($product->id);

        return [
            'stock' => $product->availableStock(),
            'level' => $this->inventory->level($product, $product->availableStock()),
            'value' => $product->stockValue(),
            'sold' => $sold->units ?? 0,
            'revenue' => $sold->revenue ?? 0,
            'lastSold' => $sold->last_sold ?? null,
            'reserved' => (int) $product->orderItems()->whereRelation('order', 'status', 'reserved')->sum('quantity'),
            'trend' => $this->trend($product),
            'movements' => $product->stockMovements()->with(['variant', 'user', 'product'])->latest()->latest('id')->paginate(10),
        ];
    }

    /** Pieces sold in each of the last twelve months. */
    private function trend(Product $product): array
    {
        $start = CarbonImmutable::today()->subMonths(11)->startOfMonth();
        $sold = $this->inventory->soldItems(DateRange::fromRequest(new Request([
            'from' => $start->toDateString(),
            'to' => CarbonImmutable::today()->endOfMonth()->toDateString(),
        ])), null, $product->id)
            ->select(['order_items.quantity', 'orders.picked_up_date'])->toBase()->get()
            ->groupBy(fn ($row) => substr($row->picked_up_date, 0, 7))->map->sum('quantity');
        $months = collect(range(0, 11))->map(fn (int $offset) => $start->addMonths($offset));

        return [
            'labels' => $months->map->format('M Y')->all(),
            'values' => $months->map(fn ($month) => (int) ($sold[$month->format('Y-m')] ?? 0))->all(),
        ];
    }
}
