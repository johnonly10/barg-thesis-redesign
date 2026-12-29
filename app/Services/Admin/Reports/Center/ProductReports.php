<?php

namespace App\Services\Admin\Reports\Center;

use App\Models\Order;
use App\Models\Product;
use App\Models\PromotionRedemption;
use App\Models\StockMovement;
use App\Services\Admin\InventoryService;
use App\Services\Admin\Reports\RevenueService;
use App\Support\Reports\ReportDocument;
use App\Support\Reports\ReportFormat as Format;
use Illuminate\Support\Collection;

/**
 * Product and inventory reports of the report center.
 */
class ProductReports
{
    private const ITEM_COLUMNS = [
        'name' => ['Product', 'text', 27],
        'variant' => ['Variant', 'text', 14],
        'sku' => ['SKU', 'text', 12],
        'category' => ['Category', 'text', 17],
    ];

    public function __construct(private InventoryService $inventory) {}

    public function inventory(ReportFilters $filters): ReportDocument
    {
        $items = $this->inventory->items($filters->categoryIds(), $filters->product?->id)
            ->when($filters->stock, fn (Collection $rows) => $rows->where('level', $filters->stock));
        $attention = $items->where('level', '!=', 'instock')->count();

        return (new ReportDocument('Inventory Report', 'INV', landscape: true))
            ->stat('Items', $items->count())
            ->stat('Pieces on hand', $items->sum('quantity'))
            ->stat('Low or out of stock', $attention)
            ->stat('Value at selling price', $items->sum('value'), 'money')
            ->finding($items->isEmpty() ? null : ($attention
                ? Format::count($attention, 'item') . ' of ' . number_format($items->count()) . ' (' . Format::value($attention / $items->count() * 100, 'percent') . ') need to be restocked.'
                : 'All items are above their reorder level.'))
            ->finding($this->largestCategory($items))
            ->table('Items on hand', self::ITEM_COLUMNS + [
                'price' => ['Price', 'money', 10],
                'quantity' => ['Stock', 'number', 7],
                'reorder' => ['Reorder at', 'number', 7],
                'level' => ['Status', 'status', 9],
                'value' => ['Value', 'money', 12],
            ], $items, ['quantity' => $items->sum('quantity'), 'value' => $items->sum('value')])
            ->note('A product with variants is listed once for every variant.');
    }

    public function stockIn(ReportFilters $filters): ReportDocument
    {
        return $this->movements($filters, new ReportDocument('Stock-In Report', 'STI', landscape: true), ['stock_in', 'return', 'restore'])
            ->note('Includes stock that came back from cancelled orders. The opening stock of a product is not a delivery and is left out.');
    }

    public function stockOut(ReportFilters $filters): ReportDocument
    {
        return $this->movements($filters, new ReportDocument('Stock-Out Report', 'STO', landscape: true), ['stock_out', 'sale', 'archive'])
            ->note('Stock leaves when an order is placed, not when it is claimed. Cancelled orders come back as stock-in.');
    }

    public function adjustments(ReportFilters $filters): ReportDocument
    {
        return $this->movements($filters, new ReportDocument('Inventory Adjustment Report', 'ADJ', landscape: true), ['adjustment']);
    }

    public function history(ReportFilters $filters): ReportDocument
    {
        return $this->movements($filters, new ReportDocument('Stock Movement History', 'STH', landscape: true), $filters->movement ? [$filters->movement] : null);
    }

    public function lowStock(ReportFilters $filters): ReportDocument
    {
        $items = $this->inventory->items($filters->categoryIds())->where('level', 'reorder')->sortBy('quantity')->values()
            ->map(fn (array $item) => $item + ['missing' => $item['reorder'] - $item['quantity'] + 1]);
        $lowest = $items->first();

        return (new ReportDocument('Low Stock Report', 'LOW', landscape: true))
            ->stat('Low stock items', $items->count())
            ->stat('Pieces left', $items->sum('quantity'))
            ->stat('Pieces to get above the reorder level', $items->sum('missing'))
            ->finding($lowest ? "{$this->itemName($lowest)} is the lowest with " . Format::count($lowest['quantity'], 'piece') . ' left.' : 'No item is at its reorder level.')
            ->table('Items at or below their reorder level', self::ITEM_COLUMNS + [
                'quantity' => ['Stock', 'number', 9],
                'reorder' => ['Reorder at', 'number', 10],
                'missing' => ['Short by', 'number', 11],
            ], $items, [], 'No item is low on stock.')
            ->note('Items without any stock are in the Out of Stock report.');
    }

    public function outOfStock(ReportFilters $filters): ReportDocument
    {
        $items = $this->inventory->items($filters->categoryIds());
        $empty = $items->where('level', 'outofstock')->values();
        $since = StockMovement::whereIn('product_id', $empty->pluck('product_id')->unique())->where('quantity_after', '<=', 0)
            ->groupBy('product_id')->selectRaw('product_id, MAX(created_at) as since')->pluck('since', 'product_id');
        $empty = $empty->map(fn (array $item) => $item + ['since' => $since[$item['product_id']] ?? null]);

        return (new ReportDocument('Out of Stock Report', 'OOS', landscape: true))
            ->stat('Out of stock items', $empty->count())
            ->stat('Products affected', $empty->unique('product_id')->count())
            ->stat('Share of all items', $items->count() ? $empty->count() / $items->count() * 100 : 0, 'percent')
            ->finding($empty->isEmpty() ? 'Every item can be ordered.' : 'Customers cannot order ' . Format::count($empty->count(), 'item') . ' until new stock is added.')
            ->table('Items without stock', self::ITEM_COLUMNS + [
                'price' => ['Price', 'money', 13],
                'since' => ['Last ran out', 'datetime', 17],
            ], $empty, [], 'No item is out of stock.');
    }

    public function sales(ReportFilters $filters): ReportDocument
    {
        $lines = $this->inventory->soldItems($filters->range, $filters->categoryIds(), $filters->product?->id)
            ->with(['order.user', 'product.category', 'variant' => fn ($variant) => $variant->withTrashed()])
            ->select('order_items.*')
            ->orderBy('orders.picked_up_date')->orderBy('order_items.id')
            ->get();
        $gross = $lines->sum(fn ($line) => $line->price * $line->quantity);
        $orderIds = $lines->pluck('order_id')->unique();
        $isPart = $filters->product || $filters->category;
        $discounts = $isPart ? 0 : (float) PromotionRedemption::whereIn('order_id', $orderIds)->sum('amount');
        $best = $lines->groupBy('product_id')->sortByDesc(fn ($rows) => $rows->sum('quantity'))->first();

        $report = (new ReportDocument('Product Sales Report', 'PSL', signatureType: 'sales', landscape: true))
            ->stat('Orders', $orderIds->count())
            ->stat('Pieces sold', $lines->sum('quantity'))
            ->stat($discounts ? 'Sales before discounts' : 'Total sales', $gross, 'money')
            ->finding($best ? "{$best->first()->product?->name} sold the most: " . Format::count($best->sum('quantity'), 'piece') . '.' : 'No paid order was claimed in this period.')
            ->finding($orderIds->isNotEmpty() ? 'An order was worth ' . Format::value(($gross - $discounts) / $orderIds->count(), 'money') . ' on average.' : null)
            ->table('Items sold', [
                'date' => ['Claimed', 'date', 11],
                'order' => ['Order', 'text', 7],
                'customer' => ['Customer', 'text', 18],
                'product' => ['Product', 'text', 21],
                'variant' => ['Variant', 'text', 12],
                'quantity' => ['Qty', 'number', 6],
                'price' => ['Unit price', 'money', 11],
                'total' => ['Total', 'money', 14],
            ], $lines->map(fn ($line) => [
                'date' => $line->order->picked_up_date,
                'order' => "#{$line->order_id}",
                'customer' => $line->order->user->name ?? null,
                'product' => $line->product->name ?? null,
                'variant' => $line->variant?->value,
                'quantity' => $line->quantity,
                'price' => $line->price,
                'total' => $line->price * $line->quantity,
            ]), ['quantity' => $lines->sum('quantity'), 'total' => $gross])
            ->note(RevenueService::RULE);

        if ($discounts) {
            $report->stat('Discounts', -$discounts, 'money')->stat('Net sales', $gross - $discounts, 'money');
        }

        if ($isPart) {
            $report->note('Bundle and coupon discounts belong to a whole order and are not taken off here.');
        }

        return $report;
    }

    public function bestSelling(ReportFilters $filters): ReportDocument
    {
        $sales = $this->inventory->salesByProduct($filters->range, $filters->categoryIds())
            ->sortBy([['units', 'desc'], ['revenue', 'desc']])->values();
        $products = Product::with('category')->findMany($sales->pluck('product_id'))->keyBy('id');
        $units = $sales->sum('units');

        $rows = $sales->map(fn (object $row, int $index) => [
            'rank' => $index + 1,
            'name' => $products[$row->product_id]->name ?? 'Deleted product',
            'category' => $products[$row->product_id]->category->name ?? null,
            'orders' => $row->orders,
            'units' => $row->units,
            'share' => $units ? $row->units / $units * 100 : 0,
            'revenue' => $row->revenue,
        ]);
        $top = $rows->take(3);

        return (new ReportDocument('Best-Selling Products Report', 'BSP', signatureType: 'product'))
            ->stat('Products sold', $rows->count())
            ->stat('Pieces sold', $units)
            ->stat('Product sales', $rows->sum('revenue'), 'money')
            ->finding($rows->isEmpty() ? 'No paid order was claimed in this period.' : "{$rows[0]['name']} is the best seller with " . Format::count($rows[0]['units'], 'piece') . '.')
            ->finding($rows->count() > 3 ? 'The top three products make up ' . Format::value($top->sum('share'), 'percent') . ' of all pieces sold.' : null)
            ->chart('ranking', $rows->take(10)->pluck('name')->all(), ['Pieces sold' => $rows->take(10)->pluck('units')])
            ->table('Ranking', [
                'rank' => ['Rank', 'number', 8],
                'name' => ['Product', 'text', 30],
                'category' => ['Category', 'text', 20],
                'orders' => ['Orders', 'number', 9],
                'units' => ['Pieces', 'number', 9],
                'share' => ['Share', 'percent', 9],
                'revenue' => ['Sales', 'money', 15],
            ], $rows, ['orders' => null, 'units' => $units, 'revenue' => $rows->sum('revenue')])
            ->note(RevenueService::RULE);
    }

    public function performance(ReportFilters $filters): ReportDocument
    {
        $sales = $this->inventory->salesByProduct($filters->range, $filters->categoryIds());
        $rows = $this->inventory->items($filters->categoryIds())->groupBy('product_id')->map(function (Collection $items, int $id) use ($sales) {
            $sold = $sales->get($id);
            $stock = $items->sum('quantity');
            $units = $sold->units ?? 0;

            return [
                'name' => $items[0]['name'],
                'category' => $items[0]['category'],
                'units' => $units,
                'revenue' => $sold->revenue ?? 0,
                'stock' => $stock,
                'rate' => $units + $stock > 0 ? $units / ($units + $stock) * 100 : 0,
                'last' => $sold->last_sold ?? null,
            ];
        });
        $median = $rows->where('units', '>', 0)->median('rate') ?? 0;
        $rows = $rows->map(fn (array $row) => $row + ['speed' => match (true) {
            $row['units'] === 0 => 'No sales',
            $row['rate'] < $median => 'Slow',
            default => 'Fast',
        }])->sortBy([['rate', 'desc'], ['name', 'asc']])->values();
        $unsold = $rows->where('speed', 'No sales');

        return (new ReportDocument('Product Performance Report', 'PPF', signatureType: 'product', landscape: true))
            ->stat('Active products', $rows->count())
            ->stat('Fast-moving', $rows->where('speed', 'Fast')->count())
            ->stat('Slow-moving', $rows->where('speed', 'Slow')->count())
            ->stat('Without sales', $unsold->count())
            ->finding($unsold->isNotEmpty() ? Format::count($unsold->count(), 'product') . ' with ' . Format::count($unsold->sum('stock'), 'piece') . ' in stock had no paid sale in this period.' : null)
            ->finding(($best = $rows->first()) && $best['units'] ? "{$best['name']} sold through fastest: " . Format::value($best['rate'], 'percent') . ' of its stock.' : null)
            ->table('Products by sell-through', [
                'name' => ['Product', 'text', 25],
                'category' => ['Category', 'text', 17],
                'units' => ['Sold', 'number', 8],
                'revenue' => ['Sales', 'money', 13],
                'stock' => ['In stock', 'number', 8],
                'rate' => ['Sell-through', 'percent', 10],
                'last' => ['Last sale', 'date', 11],
                'speed' => ['Movement', 'text', 8],
            ], $rows, ['units' => $rows->sum('units'), 'revenue' => $rows->sum('revenue'), 'stock' => $rows->sum('stock')])
            ->note('Sell-through is the number sold divided by sold plus stock. Products below the median rate of ' . Format::value($median, 'percent') . ' are slow-moving.')
            ->note('Profit cannot be shown, because the system does not keep the cost of a product.');
    }

    public function valuation(ReportFilters $filters): ReportDocument
    {
        $items = $this->inventory->items($filters->categoryIds());
        $total = $items->sum('value');
        $categories = $items->groupBy('category')->map(fn (Collection $rows, string $name) => [
            'category' => $name,
            'items' => $rows->count(),
            'quantity' => $rows->sum('quantity'),
            'value' => $rows->sum('value'),
            'share' => $total ? $rows->sum('value') / $total * 100 : 0,
        ])->sortByDesc('value')->values();
        $unpriced = $items->filter(fn (array $item) => $item['price'] <= 0 && $item['quantity'] > 0);

        return (new ReportDocument('Inventory Valuation Report', 'VAL'))
            ->stat('Items', $items->count())
            ->stat('Pieces on hand', $items->sum('quantity'))
            ->stat('Value at selling price', $total, 'money')
            ->finding($this->largestCategory($items))
            ->finding($unpriced->isNotEmpty() ? Format::count($unpriced->count(), 'item') . ' in stock without a price ' . ($unpriced->count() === 1 ? 'adds' : 'add') . ' nothing to the value.' : null)
            ->chart('ranking', $categories->take(10)->pluck('category')->all(), ['Value' => $categories->take(10)->pluck('value')], 'money')
            ->table('Value per category', [
                'category' => ['Category', 'text', 36],
                'items' => ['Items', 'number', 12],
                'quantity' => ['Pieces', 'number', 14],
                'share' => ['Share', 'percent', 14],
                'value' => ['Value', 'money', 24],
            ], $categories, ['items' => $items->count(), 'quantity' => $items->sum('quantity'), 'value' => $total])
            ->table('Value per item', [
                'name' => ['Product', 'text', 34],
                'variant' => ['Variant', 'text', 18],
                'quantity' => ['Stock', 'number', 12],
                'price' => ['Price', 'money', 16],
                'value' => ['Value', 'money', 20],
            ], $items->sortByDesc('value'), ['quantity' => $items->sum('quantity'), 'value' => $total])
            ->note('The value uses the selling price, because the system does not keep the cost of a product.');
    }

    private function movements(ReportFilters $filters, ReportDocument $report, ?array $types): ReportDocument
    {
        [$from, $to] = $filters->range->dates();
        $rows = StockMovement::with(['product', 'variant', 'user'])
            ->when($types, fn ($query) => $query->whereIn('type', $types))
            ->when($filters->categoryIds(), fn ($query, $ids) => $query->whereHas('product', fn ($product) => $product->whereIn('category_id', $ids)))
            ->filter(['product' => $filters->product?->id, 'from' => $from, 'to' => $to])
            ->latest()->latest('id')
            ->get();
        $added = $rows->where('change', '>', 0)->sum('change');
        $removed = -$rows->where('change', '<', 0)->sum('change');
        $busiest = $rows->groupBy('product_id')->sortByDesc(fn ($group) => $group->sum(fn ($row) => abs($row->change)))->first();

        $report->stat('Movements', $rows->count())->stat('Products', $rows->unique('product_id')->count());

        if ($added || ! $removed) {
            $report->stat('Pieces added', $added);
        }
        if ($removed) {
            $report->stat('Pieces removed', $removed);
        }
        if ($added && $removed) {
            $report->stat('Net change', $added - $removed, 'change');
        }

        return $report
            ->finding($busiest ? "{$busiest->first()->product?->name} changed the most: " . Format::count($busiest->sum(fn ($row) => abs($row->change)), 'piece') . ' in ' . Format::count($busiest->count(), 'movement') . '.' : 'No movement was recorded in this period.')
            ->table('Movements', [
                'date' => ['Date', 'datetime', 14],
                'item' => ['Item', 'text', 22],
                'type' => ['Type', 'text', 10],
                'change' => ['Change', 'change', 7],
                'before' => ['Before', 'number', 6],
                'after' => ['After', 'number', 6],
                'reason' => ['Reason', 'text', 17],
                'reference' => ['Reference', 'text', 8],
                'user' => ['By', 'text', 10],
            ], $rows->map(fn (StockMovement $row) => [
                'date' => $row->created_at,
                'item' => $row->itemName(),
                'type' => $row->typeLabel(),
                'change' => $row->change,
                'before' => $row->quantity_before,
                'after' => $row->quantity_after,
                'reason' => $row->reason,
                'reference' => $row->reference,
                'user' => $row->user->name ?? 'System',
            ]), ['change' => $added - $removed]);
    }

    private function largestCategory(Collection $items): ?string
    {
        $total = $items->sum('value');
        $category = $items->groupBy('category')->map->sum('value')->sortDesc();

        return $total && $category->count() > 1
            ? "{$category->keys()->first()} holds the most value: " . Format::value($category->first(), 'money') . ' (' . Format::value($category->first() / $total * 100, 'percent') . ').'
            : null;
    }

    private function itemName(array $item): string
    {
        return $item['name'] . ($item['variant'] ? " ({$item['variant']})" : '');
    }
}
