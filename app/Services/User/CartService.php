<?php

namespace App\Services\User;

use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\User;
use App\Services\Shared\PromotionService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Surfsidemedia\Shoppingcart\Facades\Cart;

/**
 * Wraps the "cart" shopping cart instance of the current session.
 */
class CartService
{
    private const COUPON = 'coupon_code';

    public function __construct(private PromotionService $promotions) {}

    public function items(): Collection
    {
        return $this->cart()->content();
    }

    public function find(string $rowId)
    {
        return $this->cart()->get($rowId);
    }

    /**
     * What the customer pays: current prices, sales, complete bundles and the coupon.
     *
     * @return array{regular: float, subtotal: float, saleSavings: float, discounts: array, savings: float, total: float, coupon: ?string, couponError: ?string}
     */
    public function summary(?User $user = null): array
    {
        $user ??= Auth::user();
        $lines = $this->refreshPrices();
        $regular = round($lines->sum(fn ($line) => $line->regular * $line->quantity), 2);
        $subtotal = round($lines->sum(fn ($line) => $line->price * $line->quantity), 2);
        $discounts = $this->promotions->bundleDiscounts($lines)->all();
        $code = Session::get(self::COUPON);
        $error = null;

        if ($code) {
            $left = $subtotal - array_sum(array_column($discounts, 'amount'));
            $coupon = $this->promotions->findCoupon($code);
            $error = $coupon ? $this->promotions->couponError($coupon, $user, $left) : 'This code does not exist or has ended.';

            if (! $error) {
                $discounts[] = ['promotion' => $coupon, 'label' => "Coupon {$coupon->code}", 'amount' => $coupon->discountOn($left)];
            }
        }

        $discount = array_sum(array_column($discounts, 'amount'));

        return [
            'regular' => $regular,
            'subtotal' => $subtotal,
            'saleSavings' => round($regular - $subtotal, 2),
            'discounts' => $discounts,
            'savings' => round($regular - $subtotal + $discount, 2),
            'total' => round(max(0, $subtotal - $discount), 2),
            'coupon' => $code,
            'couponError' => $error,
        ];
    }

    /** Keeps a coupon for the checkout. Returns the reason when it cannot be used. */
    public function applyCoupon(string $code): ?string
    {
        Session::put(self::COUPON, trim($code));
        $error = $this->summary()['couponError'];

        if ($error) {
            $this->removeCoupon();
        }

        return $error;
    }

    public function removeCoupon(): void
    {
        Session::forget(self::COUPON);
    }

    /** Pieces of a product or variant that are already in the cart. */
    public function quantityOf(Product $product, ?ProductAttributeValue $variant = null): int
    {
        return (int) $this->items()->where('id', $product->id)
            ->filter(fn ($item) => ($item->options['variant_id'] ?? null) == $variant?->id)->sum('qty');
    }

    public function count(): int
    {
        return (int) $this->cart()->count();
    }

    /** Totals formatted for the cart page. */
    public function formattedTotals(): array
    {
        $summary = $this->summary();

        return [
            'subtotal' => number_format($summary['subtotal'], 2),
            'total' => number_format($summary['total'], 2),
        ];
    }

    /**
     * Give every line the price of today, and drop products that are no longer sold.
     *
     * @return Collection<int, object> lines with product_id, regular, price and quantity
     */
    private function refreshPrices(): Collection
    {
        $products = Product::with('attributeValues')->notArchived()->findMany($this->items()->pluck('id')->unique())->keyBy('id');

        return $this->items()->map(function ($item) use ($products) {
            $product = $products->get($item->id);
            $variantId = $item->options['variant_id'] ?? null;
            $source = $variantId ? $product?->attributeValues->find($variantId) : $product;

            if (! $source) {
                $this->remove($item->rowId);

                return null;
            }

            $regular = (float) $source->price;
            $price = $this->promotions->salePrice($product, $regular);

            if ((float) $item->price !== $price) {
                $this->cart()->update($item->rowId, ['price' => $price]);
            }

            return (object) ['product_id' => $product->id, 'regular' => $regular, 'price' => $price, 'quantity' => $item->qty];
        })->filter()->values();
    }

    public function isEmpty(): bool
    {
        return $this->cart()->count() <= 0;
    }

    public function clear(): void
    {
        $this->cart()->destroy();
    }

    public function remove(string $rowId): void
    {
        $this->cart()->remove($rowId);
    }

    public function setQuantity(string $rowId, $quantity): void
    {
        $this->cart()->update($rowId, $quantity);
    }

    /**
     * Add a product, or one of its variants, to the cart.
     */
    public function add(Product $product, $quantity, ?ProductAttributeValue $variant = null): void
    {
        $attributes = $variant?->getAttributesArray();

        $this->cart()->add([
            'id' => $product->id,
            'name' => $variant ? $this->variantName($product, $attributes) : $product->name,
            'qty' => $quantity,
            'price' => $this->promotions->salePrice($product, (float) ($variant ? $variant->price : $product->price)),
            'options' => $variant ? [
                'product_id' => $product->id,
                'is_variant' => true,
                'variant_id' => $variant->id,
                'variant_quantity' => $variant->quantity,
                'variant_attributes' => $attributes,
            ] : [
                'product_id' => $product->id,
                'is_variant' => false,
                'variant_attributes' => null,
            ],
        ])->associate(Product::class);
    }

    /**
     * Reason why one more unit cannot be added to a cart line, or null when it can.
     */
    public function increaseError($item): ?string
    {
        $isVariant = $item->options['is_variant'];

        if ($item->qty + 1 > ($isVariant ? $item->options['variant_quantity'] : $item->model->quantity)) {
            return 'Cannot increase quantity. Stock is limited.';
        }

        // The quantity kept in the cart can be outdated, so the current stock decides.
        if (isset($item->options['variant_id'])) {
            $variant = ProductAttributeValue::find($item->options['variant_id']);

            return $variant && $item->qty < $variant->quantity
                ? null
                : 'Cannot increase quantity. Variant stock is limited.';
        }

        return $item->qty < Product::find($item->options['product_id'])->quantity
            ? null
            : 'Cannot increase quantity. Product stock is limited.';
    }

    /**
     * Switch a cart line to another variant. Returns false when the variant is not available.
     *
     * @param  array  $selection  variant ids keyed by product attribute id
     */
    public function changeVariant(string $rowId, Product $product, array $selection): bool
    {
        $variants = $product->attributeValues->whereIn('id', $selection)->filter->productAttribute;
        $variant = $variants->sortBy('id')->first();

        if (! $variant) {
            return false;
        }

        $attributes = collect($selection)
            ->map(fn ($id) => $variants->firstWhere('id', $id))
            ->filter()
            ->mapWithKeys(fn ($value) => [$value->productAttribute->name => $value->value])
            ->all();

        $this->cart()->update($rowId, [
            'id' => $product->id,
            'name' => $this->variantName($product, $attributes),
            'price' => $this->promotions->salePrice($product, (float) $variant->price),
            'options' => array_merge($this->find($rowId)->options->toArray(), [
                'variant_id' => $variant->id,
                'variant_attributes' => $attributes,
                'is_variant' => true,
                'variant_quantity' => $variant->quantity,
            ]),
        ]);

        return true;
    }

    private function variantName(Product $product, array $attributes): string
    {
        return $product->name . ' - ' . implode(', ', $attributes);
    }

    private function cart()
    {
        return Cart::instance('cart');
    }
}
