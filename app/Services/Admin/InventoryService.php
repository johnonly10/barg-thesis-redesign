<?php

namespace App\Services\Admin;

use App\Models\OrderItem;
use App\Models\Product;
use App\Support\Reports\DateRange;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * What is on hand and what was sold, for the dashboard, the product pages and the reports.
 */
class InventoryService
{
    /**
     * Everything that has its own stock: a variant, or a product without variants.
     *
     * @return Collection<int, array{product: Product, product_id: int, name: string, variant: ?string, sku: ?string, category: string, price: float, quantity: int, reorder: int, level: string, value: float}>
     */
    public function items(?array $categoryIds = null, ?int $productId = null): Collection
    {
        return Product::with(['category', 'attributeValues'])
            ->where('archived', 0)
            ->when($categoryIds, fn (Builder $query) => $query->whereIn('category_id', $categoryIds))
            ->when($productId, fn (Builder $query) => $query->whereKey($productId))
            ->orderBy('name')
            ->get()
            ->flatMap(fn (Product $product) => $product->attributeValues->isNotEmpty()
                ? $product->attributeValues->map(fn ($variant) => $this->item($product, $variant->value, $variant->price, $variant->quantity))->all()
                : [$this->item($product, null, $product->price, $product->quantity)])
            ->toBase()
            ->values();
    }

    public function level(Product $product, int $quantity): string
    {
        return match (true) {
            $quantity <= max(0, (int) $product->outofstock_quantity) => 'outofstock',
            $quantity <= (int) $product->reorder_quantity => 'reorder',
            default => 'instock',
        };
    }

    /**
     * Pieces, orders and revenue per product of claimed and paid orders.
     *
     * @return Collection<int, object{product_id: int, units: int, orders: int, revenue: float, last_sold: ?string}> keyed by product id
     */
    public function salesByProduct(?DateRange $range = null, ?array $categoryIds = null): Collection
    {
        return $this->soldItems($range, $categoryIds)
            ->selectRaw('order_items.product_id, SUM(order_items.quantity) as units, COUNT(DISTINCT order_items.order_id) as orders, SUM(order_items.price * order_items.quantity) as revenue, MAX(orders.picked_up_date) as last_sold')
            ->groupBy('order_items.product_id')
            ->toBase()->get()
            ->map(function (object $row) {
                $row->units = (int) $row->units;
                $row->orders = (int) $row->orders;
                $row->revenue = (float) $row->revenue;

                return $row;
            })
            ->keyBy('product_id');
    }

    /** Items of claimed and paid orders, joined with their order. */
    public function soldItems(?DateRange $range = null, ?array $categoryIds = null, ?int $productId = null): Builder
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereHas('order', fn (Builder $order) => $order->earned())
            ->when($range, fn (Builder $query) => $query
                ->whereDate('orders.picked_up_date', '>=', $range->dates()[0])
                ->whereDate('orders.picked_up_date', '<=', $range->dates()[1]))
            ->when($categoryIds, fn (Builder $query) => $query->whereHas('product', fn ($product) => $product->whereIn('category_id', $categoryIds)))
            ->when($productId, fn (Builder $query) => $query->where('order_items.product_id', $productId));
    }

    private function item(Product $product, ?string $variant, $price, $quantity): array
    {
        return [
            'product' => $product,
            'product_id' => $product->id,
            'name' => $product->name,
            'variant' => $variant,
            'sku' => $product->sku,
            'category' => $product->category->name ?? 'No category',
            'price' => (float) $price,
            'quantity' => (int) $quantity,
            'reorder' => (int) $product->reorder_quantity,
            'level' => $this->level($product, (int) $quantity),
            'value' => (float) $price * max(0, (int) $quantity),
        ];
    }
}
