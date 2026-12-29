<?php

namespace App\Services\Shared;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use Illuminate\Support\Facades\Log;

/**
 * Every rule about product and variant stock lives here.
 */
class StockService
{
    /** Admins are alerted once stock drops to this quantity. */
    private const LOW_STOCK_ALERT_LEVEL = 20;

    public function __construct(private NotificationService $notifications, private StockLedger $ledger) {}

    /**
     * Stock status of a product compared with its reorder levels.
     */
    public function statusFor(Product $product, $quantity): string
    {
        if ($quantity > $product->reorder_quantity) {
            return 'instock';
        }

        return $quantity > $product->outofstock_quantity ? 'reorder' : 'outofstock';
    }

    /**
     * Stock level used by the admin product filters: any empty variant marks the
     * product as out of stock, any variant at the reorder level marks it for reorder.
     */
    public function levelOf(Product $product): string
    {
        $quantities = $product->attributeValues->isNotEmpty()
            ? $product->attributeValues->pluck('quantity')
            : collect([$product->quantity]);

        if ($quantities->contains(fn ($quantity) => $quantity == 0)) {
            return 'outofstock';
        }

        return $quantities->contains(fn ($quantity) => $quantity <= $product->reorder_quantity) ? 'reorder' : 'instock';
    }

    /**
     * Take the ordered quantity of a cart line out of stock.
     *
     * @return int|null the variant the stock was taken from
     *
     * @throws \Exception when there is not enough stock
     */
    public function deductForCartItem($item, Order $order): ?int
    {
        $isVariant = $item->options->has('is_variant') && $item->options->has('variant_id');
        $stock = $isVariant
            ? ProductAttributeValue::lockForUpdate()->find($item->options->variant_id)
            : Product::lockForUpdate()->find($item->id);

        if (! $stock || $stock->quantity < $item->qty) {
            throw new \Exception(($isVariant ? 'Insufficient variant stock' : 'Insufficient stock') . ' for product: ' . $item->name);
        }

        $stock->quantity -= $item->qty;
        $stock->stock_status = $stock->quantity <= 0 ? 'outofstock' : 'instock';
        $this->ledger->describe(
            ['type' => 'sale', 'reason' => 'Ordered by a customer', 'reference' => "Order #{$order->id}", 'order_id' => $order->id],
            fn () => $stock->save()
        );

        if ($stock->quantity <= self::LOW_STOCK_ALERT_LEVEL) {
            $product = $isVariant ? $stock->product : $stock;
            $product->load('attributeValues.productAttribute');
            $this->notifications->sendLowStockAlert($product, $stock->quantity);
        }

        return $isVariant ? $stock->id : null;
    }

    /**
     * Put the items of a canceled order back in stock.
     */
    public function restoreForOrder(Order $order): void
    {
        foreach ($order->orderItems as $item) {
            $stock = $item->variant_id
                ? ProductAttributeValue::lockForUpdate()->find($item->variant_id)
                : Product::lockForUpdate()->find($item->product_id);

            if (! $stock) {
                continue;
            }

            $stock->quantity += $item->quantity;
            $stock->stock_status = $stock->quantity > 0 ? 'instock' : 'outofstock';
            $this->ledger->describe(
                ['type' => 'return', 'reason' => 'Order canceled', 'reference' => "Order #{$order->id}", 'order_id' => $order->id],
                fn () => $stock->save()
            );

            Log::info('Restored stock from order', [
                'order_id' => $order->id,
                'product_id' => $item->product_id,
                'variant_id' => $item->variant_id,
                'quantity_restored' => $item->quantity,
                'new_quantity' => $stock->quantity,
            ]);
        }
    }
}
