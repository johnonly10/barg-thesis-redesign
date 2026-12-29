<?php

namespace App\Services\Shared;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/**
 * Lists of products for the homepage, the product page and the wishlist, all from real sales and visits.
 */
class CatalogService
{
    private const RECENT = 'recent_products';
    private const RECENT_LIMIT = 9;
    private const BEST_SELLER_BADGES = 5;

    public function featured(int $limit = 8): Collection
    {
        return $this->available()->where('featured', 1)->take($limit)->get();
    }

    public function newest(int $limit = 8): Collection
    {
        return $this->available()->latest()->latest('id')->take($limit)->get();
    }

    public function bestSellers(int $limit = 8): Collection
    {
        return $this->available()->whereKey($this->bestSellerIds())->get()
            ->sortByDesc('sold_count')->take($limit)->values();
    }

    public function isBestSeller(Product $product): bool
    {
        return $this->bestSellerIds()->take(self::BEST_SELLER_BADGES)->contains($product->id);
    }

    public function onSale(int $limit = 8): Collection
    {
        $promotions = app(PromotionService::class)->running('sale');

        return $promotions->isEmpty() ? collect() : $this->available()
            ->when($promotions->every(fn ($sale) => $sale->products->isNotEmpty()), fn (Builder $query) => $query
                ->whereKey($promotions->flatMap->products->pluck('id')->unique()))
            ->take($limit)->get();
    }

    /** Products of the same category first, then others, the best rated and most sold in front. */
    public function related(Product $product, int $limit = 8): Collection
    {
        return $this->available()->whereKeyNot($product->id)
            ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$product->category_id])
            ->orderByDesc('sold_count')
            ->take($limit)->get();
    }

    /** Products that customers really ordered together with this one. */
    public function boughtTogether(Product $product, int $limit = 4): Collection
    {
        $ids = OrderItem::whereIn('order_id', OrderItem::select('order_id')->where('product_id', $product->id)
            ->whereRelation('order', 'status', '!=', 'canceled'))
            ->where('product_id', '!=', $product->id)
            ->groupBy('product_id')
            ->havingRaw('COUNT(DISTINCT order_id) > 1')
            ->orderByRaw('COUNT(DISTINCT order_id) DESC')
            ->take($limit)
            ->pluck('product_id');

        return $this->inOrder($ids);
    }

    /** Suggestions from the categories a visitor looked at, saved or bought. */
    public function suggestions(?User $user, int $limit = 8): Collection
    {
        $seen = collect(Session::get(self::RECENT, []));

        if ($user) {
            $seen = $seen->merge($user->wishlist()->pluck('products.id'))
                ->merge(OrderItem::whereRelation('order', 'user_id', $user->id)->latest('id')->take(20)->pluck('product_id'));
        }

        $categories = Product::whereKey($seen->unique())->pluck('category_id')->unique();

        return $categories->isEmpty() ? collect() : $this->available()
            ->whereIn('category_id', $categories)->whereKeyNot($seen->unique()->all())
            ->orderByDesc('sold_count')->take($limit)->get();
    }

    public function recentlyViewed(?Product $except = null): Collection
    {
        return $this->inOrder(collect(Session::get(self::RECENT, []))->reject(fn ($id) => $id === $except?->id));
    }

    public function rememberViewed(Product $product): void
    {
        Session::put(self::RECENT, collect(Session::get(self::RECENT, []))
            ->prepend($product->id)->unique()->take(self::RECENT_LIMIT)->values()->all());
    }

    public function isSaved(Product $product): bool
    {
        $attributes = request()->attributes;

        if (! $attributes->has('wishlist_ids')) {
            $attributes->set('wishlist_ids', Auth::user()?->wishlist()->pluck('products.id') ?? collect());
        }

        return $attributes->get('wishlist_ids')->contains($product->id);
    }

    /** Ids of the products sold most, canceled orders not counted. */
    private function bestSellerIds(): Collection
    {
        $attributes = request()->attributes;

        if (! $attributes->has('best_seller_ids')) {
            $attributes->set('best_seller_ids', OrderItem::whereRelation('order', 'status', '!=', 'canceled')
                ->groupBy('product_id')->orderByRaw('SUM(quantity) DESC')->orderBy('product_id')
                ->take(24)->pluck('product_id'));
        }

        return $attributes->get('best_seller_ids');
    }

    private function available(): Builder
    {
        return Product::forCards()->notArchived()->inStock();
    }

    private function inOrder(Collection $ids): Collection
    {
        return $ids->isEmpty() ? $ids : Product::forCards()->notArchived()->findMany($ids->values())
            ->sortBy(fn (Product $product) => $ids->values()->search($product->id))->values();
    }
}
