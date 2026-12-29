<?php

namespace App\Services\Shared;

use App\Models\Product;
use App\Models\Promotion;
use App\Models\PromotionRedemption;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Sale prices, bundles and coupon codes. Every price shown or charged in the shop comes from here.
 */
class PromotionService
{
    /** Promotions that count right now, read once per request. */
    public function running(string $kind): Collection
    {
        $attributes = request()->attributes;

        if (! $attributes->has('running_promotions')) {
            $attributes->set('running_promotions', Promotion::running()->with('products:id,name,slug,image,price')->get());
        }

        return $attributes->get('running_promotions')->where('kind', $kind)->values();
    }

    /** Forget the promotions read earlier in this request. */
    public function refresh(): void
    {
        request()->attributes->remove('running_promotions');
    }

    /** The sale with the lowest price for a product, if there is one. A sale without products counts for all of them. */
    public function saleFor(Product $product, ?float $price = null): ?Promotion
    {
        $price ??= (float) $product->price;

        return $this->running('sale')
            ->filter(fn (Promotion $sale) => $sale->products->isEmpty() || $sale->products->contains('id', $product->id))
            ->sortByDesc(fn (Promotion $sale) => $sale->discountOn($price))
            ->first(fn (Promotion $sale) => $sale->discountOn($price) > 0);
    }

    public function salePrice(Product $product, float $price): float
    {
        return round($price - ($this->saleFor($product, $price)?->discountOn($price) ?? 0), 2);
    }

    /**
     * Prices of a product for lists: from the cheapest to the most expensive variant, before and after the sale.
     *
     * @return array{regular: float[], current: float[], sale: ?Promotion}
     */
    public function range(Product $product): array
    {
        $prices = $product->attributeValues->pluck('price')->filter()->map(fn ($price) => (float) $price);
        $prices = $prices->isEmpty() ? collect([(float) $product->price]) : $prices;
        $regular = $prices->unique()->sort()->values();
        $current = $prices->map(fn ($price) => $this->salePrice($product, $price))->unique()->sort()->values();

        return [
            'regular' => array_values(array_unique([$regular->first(), $regular->last()])),
            'current' => array_values(array_unique([$current->first(), $current->last()])),
            'sale' => $this->saleFor($product, $regular->last()),
        ];
    }

    /**
     * Discounts of the bundles that are complete in the cart. A piece counts for one bundle only.
     *
     * @param  Collection  $lines  objects with product_id, price and quantity
     */
    public function bundleDiscounts(Collection $lines): Collection
    {
        $left = $lines->groupBy('product_id')->map(fn (Collection $group) => [
            'quantity' => $group->sum('quantity'),
            'price' => $group->min('price'),
        ])->all();

        return $this->running('bundle')
            ->filter(fn (Promotion $bundle) => $bundle->products->count() > 1)
            ->sortByDesc(fn (Promotion $bundle) => $bundle->discountOn($bundle->products->sum('price')))
            ->map(function (Promotion $bundle) use (&$left) {
                $ids = $bundle->products->pluck('id');
                $sets = $ids->map(fn ($id) => $left[$id]['quantity'] ?? 0)->min();

                if ($sets < 1) {
                    return null;
                }

                $price = $ids->sum(fn ($id) => $left[$id]['price']);
                $ids->each(function ($id) use (&$left, $sets) {
                    $left[$id]['quantity'] -= $sets;
                });

                return [
                    'promotion' => $bundle,
                    'label' => $bundle->name . ($sets > 1 ? " × {$sets}" : ''),
                    'amount' => round($bundle->discountOn($price) * $sets, 2),
                ];
            })
            ->filter()
            ->values();
    }

    public function findCoupon(string $code): ?Promotion
    {
        return $this->running('coupon')->first(fn (Promotion $coupon) => strcasecmp($coupon->code, trim($code)) === 0);
    }

    /** Why a customer cannot use a coupon, or null when they can. */
    public function couponError(Promotion $coupon, ?User $user, float $subtotal): ?string
    {
        if ($subtotal < (float) $coupon->min_spend) {
            return 'This code needs an order of at least ₱' . number_format($coupon->min_spend, 2) . '.';
        }

        return $this->eligibilityError($coupon, $user);
    }

    /** The rules that do not depend on the cart. */
    public function eligibilityError(Promotion $coupon, ?User $user): ?string
    {
        if ($coupon->first_order_only && $user?->orders()->where('status', '!=', 'canceled')->exists()) {
            return 'This code is only for a first order.';
        }

        if ($coupon->min_orders && ($user?->orders()->where('status', 'pickedup')->count() ?? 0) < $coupon->min_orders) {
            return "This reward opens after {$coupon->min_orders} picked-up orders.";
        }

        if ($coupon->usage_limit && $coupon->redemptions()->counted()->count() >= $coupon->usage_limit) {
            return 'This code has been fully used.';
        }

        if ($coupon->per_user_limit && $user
            && $coupon->redemptions()->counted()->where('user_id', $user->id)->count() >= $coupon->per_user_limit) {
            return 'You have already used this code.';
        }

        return null;
    }

    /** Codes that are advertised to a customer who is allowed to use them. */
    public function offersFor(?User $user): Collection
    {
        return $this->running('coupon')->where('is_featured', true)
            ->filter(fn (Promotion $coupon) => $this->eligibilityError($coupon, $user) === null)
            ->values();
    }

    /** Rewards for returning customers that are not open yet, with the orders still missing. */
    public function rewardProgress(User $user): Collection
    {
        $rewards = $this->running('coupon')->where('is_featured', true)->whereNotNull('min_orders');

        if ($rewards->isEmpty()) {
            return collect();
        }

        $orders = $user->orders()->where('status', 'pickedup')->count();

        return $rewards->filter(fn (Promotion $reward) => $reward->min_orders > $orders)
            ->map(fn (Promotion $reward) => ['promotion' => $reward, 'orders' => $orders])
            ->values();
    }

    /** Save what the bundles and the coupon took off an order. */
    public function redeem(User $user, int $orderId, array $discounts): void
    {
        foreach ($discounts as $discount) {
            PromotionRedemption::create([
                'promotion_id' => $discount['promotion']->id,
                'order_id' => $orderId,
                'user_id' => $user->id,
                'label' => $discount['label'],
                'amount' => $discount['amount'],
            ]);
        }
    }
}
