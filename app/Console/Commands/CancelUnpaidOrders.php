<?php

namespace App\Console\Commands;

use App\Services\Shared\OrderCancellationService;

class CancelUnpaidOrders extends \Illuminate\Console\Command
{
    protected $signature = 'orders:cancel-unpaid-orders {--dry-run : Only list the orders, change nothing}';

    protected $description = 'Automatically cancel unpaid orders after a given timeframe';

    public function handle(OrderCancellationService $orders): int
    {
        $unclaimed = $orders->unclaimedOrders();

        if ($this->option('dry-run')) {
            $unclaimed->each(fn ($order) => $this->line("Order #{$order->id}, pick-up {$order->reservation_date}"));
            $this->info("{$unclaimed->count()} orders would be canceled. Nothing was changed.");

            return self::SUCCESS;
        }

        $canceledCount = 0;

        foreach ($unclaimed as $order) {
            try {
                if ($orders->cancelUnclaimed($order)) {
                    $this->info("Canceled Order #{$order->id}");
                    $canceledCount++;
                }
            } catch (\Exception $e) {
                $this->error("Failed to cancel Order #{$order->id}: " . $e->getMessage());
            }
        }

        $this->info("Auto-cancel completed. {$canceledCount} orders canceled.");

        return self::SUCCESS;
    }
}
