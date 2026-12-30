<?php

namespace App\Services\User;

use App\Helpers\TimeSlotHelper;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Promotion;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Shared\NotificationService;
use App\Services\Shared\PromotionService;
use App\Services\Shared\StockService;
use Carbon\Carbon;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class OrderPlacementService
{
    private const MAX_ORDERS_PER_SLOT = 50;

    /** Pick-up is possible from Monday to Thursday, the first time three days from now. */
    private const PICK_UP_DAYS = [Carbon::MONDAY, Carbon::TUESDAY, Carbon::WEDNESDAY, Carbon::THURSDAY];
    private const DAYS_AHEAD = 3;

    public function __construct(
        private CartService $cart,
        private StockService $stock,
        private NotificationService $notifications,
        private PromotionService $promotions,
    ) {}

    /**
     * Turn the current cart into a reserved order. Nothing is saved when an item is out of stock.
     *
     * @param  mixed  $shownTotal  total on the page the customer confirmed
     *
     * @throws \Exception when the day, the slot, the stock or the shown total is not valid any more
     */
    public function place(User $user, ?string $date, ?string $timeSlot, mixed $shownTotal = null): Order
    {
        if ($this->cart->isEmpty()) {
            throw new \Exception('Your cart is empty.');
        }

        $this->checkDate($date);

        if (! in_array($timeSlot, TimeSlotHelper::time())) {
            throw new \Exception('Invalid time slot selected.');
        }

        $save = fn () => DB::transaction(function () use ($user, $date, $timeSlot, $shownTotal) {
            // Two customers cannot take the last use of a promotion at the same time.
            Promotion::running()->where('kind', '!=', 'sale')->lockForUpdate()->pluck('id');
            $this->promotions->refresh();
            $summary = $this->cart->summary($user);

            if ($this->cart->isEmpty()) {
                throw new \Exception('The products in your cart are no longer sold.');
            }

            if (is_numeric($shownTotal) && abs($shownTotal - $summary['total']) >= 0.01) {
                throw new \Exception('The total of your cart has changed to ₱' . number_format($summary['total'], 2) . '. Please review it and confirm again.');
            }

            $order = Order::create([
                'user_id' => $user->id,
                'total' => $summary['total'],
                'reservation_date' => $date,
                'time_slot' => $timeSlot,
                'status' => 'reserved',
            ]);

            foreach ($this->cart->items() as $item) {
                $orderItem = new OrderItem();
                $orderItem->product_id = $item->id;
                $orderItem->order_id = $order->id;
                $orderItem->price = $item->price;
                $orderItem->quantity = $item->qty;
                $orderItem->variant_id = $this->stock->deductForCartItem($item, $order);
                $orderItem->save();
            }

            $this->promotions->redeem($user, $order->id, $summary['discounts']);

            Transaction::create([
                'order_id' => $order->id,
                'amount_paid' => 0,
                'change' => 0,
                'status' => 'unpaid',
            ]);

            return $order;
        });

        try {
            // Orders for one slot are saved one after the other, so that two customers cannot take its last place.
            $order = Cache::lock("pick-up-slot:{$date}:{$timeSlot}", 30)->block(10, function () use ($date, $timeSlot, $save) {
                if ($this->remainingSlots($date)[$timeSlot] <= 0) {
                    throw new \Exception('Selected time slot is fully booked.');
                }

                return $save();
            });
        } catch (LockTimeoutException) {
            throw new \Exception('Many customers are ordering for this time slot. Please try again.');
        }

        $this->notifications->sendOrderPlace($user, $order);

        $this->cart->clear();
        $this->cart->removeCoupon();
        Session::put('order_id', $order->id);

        return $order;
    }

    /**
     * Free places for every pick-up slot of a day.
     */
    public function remainingSlots(?string $date): array
    {
        $reserved = Order::where('reservation_date', $date)
            ->where('status', 'reserved')
            ->groupBy('time_slot')
            ->selectRaw('time_slot, count(*) as total')
            ->pluck('total', 'time_slot');

        return collect(TimeSlotHelper::time())
            ->mapWithKeys(fn ($slot) => [$slot => max(self::MAX_ORDERS_PER_SLOT - ($reserved[$slot] ?? 0), 0)])
            ->all();
    }

    private function checkDate(?string $date): void
    {
        $day = $date && Carbon::hasFormat($date, 'Y-m-d') ? Carbon::createFromFormat('Y-m-d', $date, 'Asia/Manila')->startOfDay() : null;

        if (! $day || ! in_array($day->dayOfWeek, self::PICK_UP_DAYS) || $day->lt(now('Asia/Manila')->startOfDay()->addDays(self::DAYS_AHEAD))) {
            throw new \Exception('Please choose a pick-up date from Monday to Thursday, at least ' . self::DAYS_AHEAD . ' days from today.');
        }
    }
}
