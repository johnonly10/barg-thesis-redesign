<?php

namespace App\Services\Admin\Reports;

use App\Models\Order;
use App\Models\Payment;
use App\Support\Reports\DateRange;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The one place that decides what counts as revenue.
 *
 * Products: orders that were claimed and paid, on the day they were claimed.
 * Rentals: completed reservations, on the day they were booked (as in the facility reports).
 */
class RevenueService
{
    public const RULE = 'Revenue only includes claimed orders with a recorded payment and completed reservations. Pending, reserved, unpaid and cancelled transactions are left out.';

    /** Totals of the range. */
    public function totals(DateRange $range): array
    {
        $days = $this->byDay($range);

        return [
            'products' => $days->sum('products'),
            'rentals' => $days->sum('rentals'),
            'total' => $days->sum('products') + $days->sum('rentals'),
            'orders' => $days->sum('orders'),
            'reservations' => $days->sum('reservations'),
        ];
    }

    /**
     * One row for every day, week, month or year of the range, empty ones included.
     *
     * @return Collection<int, array{label: string, orders: int, products: float, reservations: int, rentals: float, total: float}>
     */
    public function series(DateRange $range, string $unit): Collection
    {
        $days = $this->byDay($range)->groupBy(fn (array $day) => $this->bucket(CarbonImmutable::parse($day['date']), $unit)->toDateString());
        $rows = collect();

        for ($start = $this->bucket($range->from, $unit); $start->lte($range->to); $start = $start->add(1, $unit)) {
            $bucket = $days->get($start->toDateString(), collect());
            $end = $start->add(1, $unit)->subDay();

            $rows->push([
                'label' => match ($unit) {
                    'day' => $start->format('M j, Y'),
                    'week' => $start->max($range->from)->format('M j') . ' - ' . $end->min($range->to)->format('M j, Y'),
                    'month' => $start->format('M Y'),
                    default => $start->format('Y'),
                },
                'orders' => $bucket->sum('orders'),
                'products' => $bucket->sum('products'),
                'reservations' => $bucket->sum('reservations'),
                'rentals' => $bucket->sum('rentals'),
                'total' => $bucket->sum('products') + $bucket->sum('rentals'),
            ]);
        }

        return $rows;
    }

    /** Orders that were handed over without a payment on record; they need a check and are not revenue. */
    public function claimedWithoutPayment(?DateRange $range = null): object
    {
        return Order::where('status', 'pickedup')->unpaid()
            ->when($range, fn ($query) => $query->whereDate('picked_up_date', '>=', $range->dates()[0])->whereDate('picked_up_date', '<=', $range->dates()[1]))
            ->selectRaw('COUNT(*) as orders, COALESCE(SUM(total), 0) as amount')
            ->toBase()->first();
    }

    private function byDay(DateRange $range): Collection
    {
        [$from, $to] = $range->dates();

        $orders = Order::earned()
            ->whereDate('picked_up_date', '>=', $from)->whereDate('picked_up_date', '<=', $to)
            ->selectRaw('DATE(picked_up_date) as day, COUNT(*) as orders, SUM(total) as amount')
            ->groupByRaw('DATE(picked_up_date)')->toBase()->get()
            ->map(fn ($row) => ['date' => $row->day, 'orders' => (int) $row->orders, 'products' => (float) $row->amount, 'reservations' => 0, 'rentals' => 0.0]);

        $rentals = Payment::where('status', 'completed')
            ->whereBetween('created_at', $range->bounds())
            ->selectRaw('DATE(created_at) as day, COUNT(*) as reservations, SUM(total_price) as amount')
            ->groupByRaw('DATE(created_at)')->toBase()->get()
            ->map(fn ($row) => ['date' => $row->day, 'orders' => 0, 'products' => 0.0, 'reservations' => (int) $row->reservations, 'rentals' => (float) $row->amount]);

        return $orders->concat($rentals);
    }

    private function bucket(CarbonImmutable $date, string $unit): CarbonImmutable
    {
        return $date->startOf($unit)->startOfDay();
    }
}
