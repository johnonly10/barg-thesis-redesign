<?php

namespace App\Services\User;

use App\Models\Order;
use App\Models\ProductAttributeValue;
use App\Models\User;
use Carbon\Carbon;

class OrderRebookingService
{
    private const REBOOKING_HOURS = 24;

    public function __construct(private CartService $cart) {}

    public function findRebookable(User $user, $orderId): ?Order
    {
        return Order::where('id', $orderId)
            ->where('user_id', $user->id)
            ->where('status', 'canceled')
            ->whereHas('transaction', fn ($query) => $query->where('status', 'unpaid'))
            ->with(['orderItems.product.attributeValues.productAttribute', 'orderItems.variant', 'transaction'])
            ->first();
    }

    /**
     * Only orders canceled by the system can be rebooked: those have a reason but no "updated by".
     */
    public function wasCanceledManually(Order $order): bool
    {
        return empty($order->canceled_reason) || ! is_null($order->updated_by);
    }

    public function hasExpired(Order $order): bool
    {
        return Carbon::parse($order->canceled_date)->diffInHours(now()) > self::REBOOKING_HOURS;
    }

    /**
     * Replace the cart with the items of the order that are still available.
     *
     * @return array{added: int, skipped: string[]}
     */
    public function fillCart(Order $order): array
    {
        $this->cart->clear();
        $added = 0;
        $skipped = [];

        foreach ($order->orderItems as $item) {
            $product = $item->product;

            if (! $product) {
                $skipped[] = "Product #{$item->product_id} no longer exists";
                continue;
            }

            $variant = $item->variant_id ? ProductAttributeValue::find($item->variant_id) : null;
            $stock = $item->variant_id ? $variant : $product;

            if (! $stock || $stock->quantity < $item->quantity || $stock->stock_status === 'outofstock') {
                $skipped[] = $product->name . ($item->variant_id ? ' - variant out of stock' : ' - out of stock');
                continue;
            }

            $this->cart->add($product, $item->quantity, $variant);
            $added++;
        }

        return compact('added', 'skipped');
    }
}
