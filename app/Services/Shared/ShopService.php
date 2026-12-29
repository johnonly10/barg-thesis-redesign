<?php

namespace App\Services\Shared;

use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Product catalog shown to customers.
 */
class ShopService
{
    private const PRICE_RANGES = [
        '0-50' => [0, 50],
        '50-100' => [50, 100],
        '100-200' => [100, 200],
        '200-500' => [200, 500],
    ];

    public function __construct(private PromotionService $promotions) {}

    /**
     * Parent categories with the number of products of the category and its children.
     */
    public function categories(): Collection
    {
        return Category::withCount([
            'products as direct_products_count',
            'children' => fn ($query) => $query->withCount('products'),
        ])
            ->with(['children' => fn ($query) => $query->withCount('products')])
            ->whereNull('parent_id')
            ->orderBy('name', 'ASC')
            ->get()
            ->each(function (Category $category) {
                $category->total_products = $category->direct_products_count + $category->children->sum('products_count');
            });
    }

    public function paginateProducts($order, ?string $categories, ?string $sex, ?string $priceRange, string $search = '', array $only = []): LengthAwarePaginator
    {
        $categoryIds = $categories
            ? Category::whereIn('id', explode(',', $categories))->pluck('id')->all()
            : [];

        $query = Product::where('archived', false)
            ->forCards()
            ->when(in_array('stock', $only), fn (Builder $query) => $query->inStock())
            ->when(in_array('sale', $only), fn (Builder $query) => $this->onlyOnSale($query))
            ->when($categoryIds, fn (Builder $query) => $query->whereIn('category_id', $categoryIds))
            ->when($search !== '', fn (Builder $query) => $query->whereAny(['name', 'short_description'], 'LIKE', "%{$search}%"))
            ->when($sex, fn (Builder $query) => $query->where('sex', $sex))
            ->tap(fn (Builder $query) => $this->applyPriceRange($query, $priceRange));

        if ($order == 5) {
            return $this->orderByBestSelling($query)->paginate(9);
        }

        if ((string) $categories === '') {
            $query->whereNotNull('category_id');
        }

        match ((int) $order) {
            1 => $query->orderBy('created_at', 'DESC'),
            2 => $query->orderBy('created_at', 'ASC'),
            3 => $this->orderByPrice($query, 'MIN', 'ASC'),
            4 => $this->orderByPrice($query, 'MAX', 'DESC'),
            6 => $query->orderByDesc('rating')->orderByDesc('reviews_count'),
            default => $query->orderBy('id', 'DESC'),
        };

        return $query->paginate(9);
    }

    private function onlyOnSale(Builder $query): void
    {
        $sales = $this->promotions->running('sale');

        // A sale without products counts for everything.
        if (! $sales->contains(fn ($sale) => $sale->products->isEmpty())) {
            $query->whereKey($sales->flatMap->products->pluck('id')->unique()->all());
        }
    }

    private function applyPriceRange(Builder $query, ?string $range): void
    {
        if ($range === '500+') {
            $query->where(fn (Builder $q) => $q
                ->where('price', '>', 500)
                ->orWhereHas('attributeValues', fn ($variant) => $variant->where('price', '>', 500)));
        } elseif ($limits = self::PRICE_RANGES[$range] ?? null) {
            $query->where(fn (Builder $q) => $q
                ->where(fn ($base) => $base->where('price', '>', 0)->whereBetween('price', $limits))
                ->orWhereHas('attributeValues', fn ($variant) => $variant->whereBetween('price', $limits)));
        }
    }

    /**
     * Products with variants are sorted by their cheapest or most expensive variant.
     */
    private function orderByPrice(Builder $query, string $aggregate, string $direction): Builder
    {
        return $query->orderByRaw("COALESCE(
            (SELECT {$aggregate}(price) FROM product_attribute_values
             WHERE product_attribute_values.product_id = products.id AND price IS NOT NULL),
            products.price
        ) {$direction}");
    }

    private function orderByBestSelling(Builder $query): Builder
    {
        $ids = OrderItem::select('product_id')
            ->whereRelation('order', 'status', '!=', 'canceled')
            ->groupBy('product_id')
            ->orderByRaw('SUM(quantity) DESC')
            ->pluck('product_id');

        return $query->whereIn('id', $ids)
            ->when($ids->isNotEmpty(), fn (Builder $q) => $q->orderByRaw('FIELD(id, ' . $ids->implode(',') . ')'));
    }
}
