<?php

namespace App\Services\Admin\Reports;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class BillingReportService
{
    /**
     * Orders of the billing statements. With a category, only its items are loaded.
     */
    public function orders(array $filters): Builder
    {
        $category = $filters['category'] ?? null;
        $start = $filters['start_date'] ?? null;
        $end = $filters['end_date'] ?? null;

        return Order::with([
            'user',
            'discounts',
            'orderItems' => fn ($items) => $items->when($category, fn ($query) => $query->whereRelation('product', 'category_id', $category)),
            'orderItems.product.category',
            'orderItems.variant',
        ])
            ->when($filters['status'] ?? null, fn (Builder $query, $status) => $query->where('status', $status))
            ->when($category, fn (Builder $query) => $query->whereRelation('orderItems.product', 'category_id', $category))
            ->when($start, fn (Builder $query) => $query->where('reservation_date', '>=', Carbon::parse($start)->startOfDay()))
            ->when($end, fn (Builder $query) => $query->where('reservation_date', '<=', Carbon::parse($end)->endOfDay()));
    }

    public function grandTotal(Collection $orders, ?string $category = null)
    {
        return $orders->flatMap->orderItems->sum(fn ($item) => $item->price * $item->quantity) - $this->discountTotal($orders, $category);
    }

    /** Bundles and coupons belong to a whole order, so they are left out of a report about one category. */
    public function discountTotal(Collection $orders, ?string $category = null): float
    {
        return $category ? 0 : (float) $orders->flatMap->discounts->sum('amount');
    }
}
