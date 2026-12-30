<?php

namespace App\Services\Admin;

use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Shared\OrderCancellationService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    private const DATE_COLUMNS = ['created_at', 'reservation_date', 'picked_up_date', 'canceled_date'];

    public function __construct(private OrderCancellationService $cancellations) {}

    public function paginate(array $filters): LengthAwarePaginator
    {
        $filters = array_filter($filters, 'filled');
        $dateColumn = in_array($filters['date_type'] ?? null, self::DATE_COLUMNS) ? $filters['date_type'] : 'created_at';

        $query = Order::with(['user.course.college', 'orderItems.product', 'orderItems.variant'])
            ->when($filters['search'] ?? null, fn (Builder $query, $search) => $this->applySearch($query, trim($search)))
            ->when($filters['order_status'] ?? null, fn (Builder $query, $status) => $query->where('status', $status))
            ->when($filters['time_slot_range'] ?? null, fn (Builder $query, $slot) => $query->where('time_slot', $slot))
            ->when($filters['date_from'] ?? null, fn (Builder $query, $date) => $query->where($dateColumn, '>=', Carbon::parse($date)->startOfDay()))
            ->when($filters['date_to'] ?? null, fn (Builder $query, $date) => $query->where($dateColumn, '<=', Carbon::parse($date)->endOfDay()));

        match ($filters['transaction_status'] ?? null) {
            'paid' => $query->paid(),
            'unpaid' => $query->unpaid(),
            default => null,
        };

        match ($filters['sort_by'] ?? 'newest') {
            'oldest' => $query->orderBy('reservation_date', 'desc')->orderBy('time_slot', 'asc'),
            'amount_high' => $query->orderBy('total', 'desc'),
            'amount_low' => $query->orderBy('total', 'asc'),
            'reservation_date' => $query->orderBy('reservation_date', 'asc'),
            default => $query->orderByRaw("FIELD(status, 'reserved', 'canceled', 'pickedup')")
                ->orderBy('reservation_date', 'asc')
                ->orderBy('time_slot', 'asc'),
        };

        $orders = $query->paginate(12)->withQueryString();
        $paidOrderIds = Transaction::whereIn('order_id', $orders->pluck('id'))->where('status', 'paid')->pluck('order_id');

        $orders->each(function (Order $order) use ($paidOrderIds) {
            $order->transaction_status = $paidOrderIds->contains($order->id) ? 'paid' : 'unpaid';
            $order->items_count = $order->orderItems->sum('quantity');
        });

        return $orders;
    }

    public function countByStatus(): array
    {
        return Order::countByStatus(['reserved', 'pickedup', 'canceled']);
    }

    public function latestTransaction(Order $order): ?Transaction
    {
        return Transaction::where('order_id', $order->id)->latest()->first();
    }

    /**
     * Cancel an unpaid order, put its items back in stock and notify the customer.
     *
     * @throws ValidationException when the order is canceled, picked up or paid already
     */
    public function cancel(Order $order, string $reason, User $admin): void
    {
        if (! $this->cancellations->cancel($order, $reason, $admin)) {
            throw ValidationException::withMessages(['canceled_reason' => $this->finalMessage($order->fresh())]);
        }
    }

    /**
     * Record the payment and mark the order as picked up.
     *
     * @throws ValidationException when the order is canceled or picked up already
     */
    public function completePayment(Order $order, $amountPaid, User $admin): Transaction
    {
        return DB::transaction(function () use ($order, $amountPaid, $admin) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if ($order->status !== 'reserved') {
                throw ValidationException::withMessages(['amount_paid' => $this->finalMessage($order)]);
            }

            $transaction = Transaction::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'amount_paid' => $amountPaid,
                    'change' => $amountPaid - $order->total,
                    'status' => 'paid',
                    'processed_by' => $admin->id,
                    'processed_at' => now(),
                ]
            );

            $order->update([
                'status' => 'pickedup',
                'picked_up_date' => now(),
                'updated_by' => $admin->id,
            ]);

            return $transaction;
        });
    }

    private function finalMessage(Order $order): string
    {
        return $order->status === 'canceled'
            ? 'This order is already canceled and cannot be changed.'
            : 'This order is already paid and cannot be changed. Refunds are handled at the office.';
    }

    private function applySearch(Builder $query, string $search): Builder
    {
        return $query->where(function ($q) use ($search) {
            $q->where('id', $search)
                ->orWhereHas('user', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'LIKE', "%{$search}%")
                        ->orWhere('email', 'LIKE', "%{$search}%");
                })
                ->orWhereHas('orderItems.product', fn ($product) => $product->where('name', 'LIKE', "%{$search}%"));

            match (strtolower($search)) {
                'paid' => $q->orWhere(fn ($paid) => $paid->paid()),
                'unpaid' => $q->orWhere(fn ($unpaid) => $unpaid->unpaid()),
                default => null,
            };
        });
    }
}
