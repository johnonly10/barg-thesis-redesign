<?php

namespace App\Services\Shared;

use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;

/**
 * Writes the stock history. StockObserver calls it for every saved change of a quantity,
 * so a change is recorded no matter which part of the system makes it.
 */
class StockLedger
{
    private array $context = [];

    /**
     * Describe the changes that are made inside the callback: type, reason, reference or order_id.
     */
    public function describe(array $context, callable $callback): mixed
    {
        $previous = $this->context;
        $this->context = $context;

        try {
            return $callback();
        } finally {
            $this->context = $previous;
        }
    }

    public function record(Product|ProductAttributeValue $stock, int $before, int $after, ?string $type = null): void
    {
        if ($before === $after) {
            return;
        }

        $isVariant = $stock instanceof ProductAttributeValue;

        StockMovement::create(array_merge([
            'type' => 'adjustment',
            'reason' => 'Changed in the product form',
            'user_id' => Auth::id(),
        ], $this->context, array_filter(['type' => $type]), [
            'product_id' => $isVariant ? $stock->product_id : $stock->id,
            'variant_id' => $isVariant ? $stock->id : null,
            'change' => $after - $before,
            'quantity_before' => $before,
            'quantity_after' => $after,
        ]));
    }
}
