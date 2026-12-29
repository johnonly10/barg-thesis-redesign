<?php

namespace App\Observers;

use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Services\Shared\StockLedger;

/**
 * Records every change of the quantity of a product or variant in the stock history.
 */
class StockObserver
{
    public function __construct(private StockLedger $ledger) {}

    public function created(Product|ProductAttributeValue $stock): void
    {
        $this->ledger->record($stock, 0, (int) $stock->quantity, 'opening');
    }

    public function updated(Product|ProductAttributeValue $stock): void
    {
        if ($stock->wasChanged('quantity')) {
            $this->ledger->record($stock, (int) $stock->getOriginal('quantity'), (int) $stock->quantity);
        }
    }

    public function deleted(Product|ProductAttributeValue $stock): void
    {
        if ($stock instanceof ProductAttributeValue) {
            $this->ledger->describe(['reason' => 'Variant archived'], fn () => $this->ledger->record($stock, (int) $stock->quantity, 0, 'archive'));
        }
    }

    public function restored(ProductAttributeValue $stock): void
    {
        $this->ledger->describe(['reason' => 'Variant restored'], fn () => $this->ledger->record($stock, 0, (int) $stock->quantity, 'restore'));
    }
}
