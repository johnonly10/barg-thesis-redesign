<?php

namespace App\Console\Commands;

use App\Services\Shared\OrderCancellationService;

class CancelUnpaidOrders extends \Illuminate\Console\Command
{
    protected $signature = 'orders:cancel-unpaid-orders';

    protected $description = 'Automatically cancel unpaid orders after a given timeframe';

    public function handle(OrderCancellationService $orders): int
    {
        $canceledCount = 0;

        foreach ($orders->unclaimedOrders() as $order) {
            try {
                $orders->cancelUnclaimed($order);
                $this->info("Canceled Order #{$order->id}");
                $canceledCount++;
            } catch (\Exception $e) {
                $this->error("Failed to cancel Order #{$order->id}: " . $e->getMessage());
            }
        }

        $this->info("Auto-cancel completed. {$canceledCount} orders canceled.");

        return self::SUCCESS;
    }
}
