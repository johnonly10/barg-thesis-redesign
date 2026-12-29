<?php

namespace App\Services\Admin;

use App\Exceptions\ActionNotAllowedException;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\StockMovement;
use App\Services\Shared\NotificationService;
use App\Services\Shared\StockLedger;
use App\Services\Shared\StockService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Stock that an admin adds, removes or counts by hand.
 */
class StockManagementService
{
    public function __construct(
        private StockLedger $ledger,
        private StockService $stock,
        private NotificationService $notifications,
    ) {}

    public function paginate(array $filters): LengthAwarePaginator
    {
        return StockMovement::with(['product', 'variant', 'user'])
            ->filter($filters)
            ->latest()->latest('id')
            ->paginate(20)
            ->withQueryString();
    }

    /**
     * stock_in adds the quantity, stock_out removes it and adjustment sets it to the counted number.
     *
     * @return int the new quantity
     *
     * @throws ActionNotAllowedException when more is removed than there is
     */
    public function change(Product $product, ?int $variantId, string $type, int $quantity, string $reason, ?string $reference): int
    {
        $wasInStock = $product->stock_status === 'instock';

        $after = DB::transaction(function () use ($product, $variantId, $type, $quantity, $reason, $reference) {
            // The row is locked, so an order that is placed at the same moment is not lost.
            $stock = $variantId
                ? ProductAttributeValue::where('product_id', $product->id)->lockForUpdate()->findOrFail($variantId)
                : Product::lockForUpdate()->findOrFail($product->id);

            $before = (int) $stock->quantity;
            $after = match ($type) {
                'stock_in' => $before + $quantity,
                'stock_out' => $before - $quantity,
                'adjustment' => $quantity,
            };

            if ($after < 0) {
                throw new ActionNotAllowedException(['message' => "Only {$before} in stock, so {$quantity} cannot be removed."], 422);
            }

            if ($after === $before) {
                throw new ActionNotAllowedException(['message' => 'The stock is already at that quantity.'], 422);
            }

            $this->ledger->describe(compact('type', 'reason', 'reference'), function () use ($stock, $after, $variantId) {
                $stock->quantity = $after;

                if ($variantId) {
                    $stock->stock_status = $after > 0 ? 'instock' : 'outofstock';
                }

                $stock->save();
            });

            $product->refresh()->load('attributeValues');
            $product->stock_status = $this->stock->statusFor($product, $product->availableStock());
            $product->save();

            return $after;
        });

        if (! $wasInStock && $product->stock_status === 'instock') {
            $this->notifications->sendStockUpdate($product, "Good news! The product {$product->name} is now back in stock.");
        }

        return $after;
    }
}
