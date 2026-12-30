<?php

namespace App\Services\Shared;

use App\Models\Order;
use App\Models\User;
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
     * Its transaction stays unpaid: that is what lets the customer book the order again.
     */
    public function cancelUnclaimed(Order $order): bool
    {
        return $this->cancel($order, self::UNCLAIMED_REASON);
    }

    /**
     * Cancel a reserved order, put its items back in stock and tell the customer. A paid order is final.
     *
     * @param  User|null  $admin  who cancels it, null when the system does
     * @return bool false when the order was paid or canceled already
     */
    public function cancel(Order $order, string $reason, ?User $admin = null): bool
    {
        return DB::transaction(function () use ($order, $reason, $admin) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if ($order->status !== 'reserved' || $order->transaction?->status === 'paid') {
                return false;
            }

            $this->stock->restoreForOrder($order);

            $order->update([
                'status' => 'canceled',
                'canceled_date' => now(),
                'canceled_reason' => $reason,
                'updated_by' => $admin?->id,
            ]);

            $order->user?->notify(new OrderCanceledNotification($order));

            return true;
        });
    }
}
