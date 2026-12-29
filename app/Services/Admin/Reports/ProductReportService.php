<?php

namespace App\Services\Admin\Reports;

use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProductReportService
{
    /**
     * Names and order counts of the ten most and least ordered products.
     */
    public function popularity(): array
    {
        $most = Product::join('order_items', 'products.id', '=', 'order_items.product_id')
            ->select('products.name', DB::raw('COUNT(*) as total_orders'))
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_orders')
            ->limit(10)
            ->toBase()
            ->get();

        $least = Product::leftJoin('order_items', 'products.id', '=', 'order_items.product_id')
            ->select('products.name', DB::raw('COUNT(order_items.id) as total_orders'))
            ->groupBy('products.id', 'products.name')
            ->orderBy('total_orders')
            ->limit(10)
            ->toBase()
            ->get();

        return [
            'mostFrequentLabels' => $most->pluck('name'),
            'mostFrequentData' => $most->pluck('total_orders'),
            'leastBoughtLabels' => $least->pluck('name'),
            'leastBoughtData' => $least->pluck('total_orders'),
        ];
    }

    /**
     * Active products, optionally of one category.
     */
    public function listing($categoryId): Builder
    {
        return Product::with(['category', 'attributeValues'])
            ->where('archived', 0)
            ->when($categoryId, fn (Builder $query) => $query->where('category_id', $categoryId));
    }

    /**
     * Products for the inventory report, with the stock added up over their variants.
     */
    public function inventory(?string $startDate, ?string $endDate, ?string $stockStatus): Collection
    {
        return Product::with(['category', 'orderItems', 'attributeValues'])
            ->when($startDate && $endDate, fn (Builder $query) => $query->whereBetween('updated_at', [
                Carbon::parse($startDate)->startOfDay(),
                Carbon::parse($endDate)->endOfDay(),
            ]))
            ->get()
            ->filter(fn (Product $product) => match ($stockStatus) {
                'instock' => $product->current_stock > $product->reorder_quantity,
                'outofstock' => $product->current_stock <= $product->outofstock_quantity,
                'reorder' => $product->current_stock > $product->outofstock_quantity
                    && $product->current_stock <= $product->reorder_quantity,
                default => true,
            });
    }

    public function stockStatusLabel(?string $stockStatus): ?string
    {
        return match ($stockStatus) {
            'instock' => 'In Stock',
            'outofstock' => 'Low Stock',
            'reorder' => 'Reorder Level',
            default => null,
        };
    }
}
