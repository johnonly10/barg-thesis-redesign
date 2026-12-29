<?php

namespace App\Services\Shared;

use App\Models\Order;
use App\Notifications\OrderCanceledNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OrderCancellationService
{
    private const UNCLAIMED_REASON = 'Your reservation was not claimed or paid within 24 hours after the reservation date.';

    public function __construct(private StockService $stock) {}

    /**
     * Unpaid orders whose reservation date has passed.
     */
    public function unclaimedOrders(): Collection
    {
        return Order::where('status', 'reserved')
            ->whereDate('reservation_date', '<', now()->subHours(24)->startOfDay())
            ->whereHas('transaction', fn ($query) => $query->where('status', 'unpaid'))
            ->get();
    }

    /**
     * Cancel an unclaimed order, put its items back in stock and tell the customer.
     */
    public function cancelUnclaimed(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $this->stock->restoreForOrder($order);

            $order->update([
                'status' => 'canceled',
                'canceled_date' => now(),
                'canceled_reason' => self::UNCLAIMED_REASON,
                'updated_by' => null,
            ]);

            $order->transaction?->update(['status' => 'canceled']);
            $order->user?->notify(new OrderCanceledNotification($order));
        });
    }
}
