<?php

namespace App\Services\Admin\Reports\Center;

use App\Models\AddonPayment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PromotionRedemption;
use App\Services\Admin\InventoryService;
use App\Services\Admin\Reports\RevenueService;
use App\Support\Reports\DateRange;
use App\Support\Reports\ReportDocument;
use App\Support\Reports\ReportFormat as Format;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Revenue and transaction reports of the report center.
 */
class FinancialReports
{
    private const DATE_NOTE = 'Product sales are counted on the day the order was claimed, rentals on the day the reservation was booked.';

    public function __construct(private RevenueService $revenue, private InventoryService $inventory) {}

    public function daily(ReportFilters $filters): ReportDocument
    {
        return $this->revenue($filters->range, 'day', 'Daily Revenue Report', 'RVD');
    }

    public function weekly(ReportFilters $filters): ReportDocument
    {
        return $this->revenue($filters->range, 'week', 'Weekly Revenue Report', 'RVW');
    }

    public function monthly(ReportFilters $filters): ReportDocument
    {
        return $this->revenue($filters->range, 'month', 'Monthly Revenue Report', 'RVM');
    }

    public function annual(ReportFilters $filters): ReportDocument
    {
        $range = DateRange::fromRequest(new Request([
            'from' => today()->subYears(4)->startOfYear()->toDateString(),
            'to' => today()->endOfYear()->toDateString(),
        ]));

        return $this->revenue($range, 'year', 'Annual Revenue Report', 'RVY')->filter('Years', $range->from->year . ' to ' . $range->to->year);
    }

    public function sales(ReportFilters $filters): ReportDocument
    {
        $range = $filters->range;
        $lines = $this->inventory->soldItems($range)->with('product.category')->select('order_items.*')->get();
        $gross = $lines->sum(fn ($line) => $line->price * $line->quantity);
        $discounts = (float) PromotionRedemption::whereIn('order_id', $lines->pluck('order_id')->unique())->sum('amount');
        $categories = $lines->groupBy(fn ($line) => $line->product->category->name ?? 'No category')
            ->map(fn (Collection $rows, string $name) => [
                'category' => $name,
                'orders' => $rows->unique('order_id')->count(),
                'units' => $rows->sum('quantity'),
                'sales' => $sales = $rows->sum(fn ($line) => $line->price * $line->quantity),
                'share' => $gross ? $sales / $gross * 100 : 0,
            ])->toBase()->sortByDesc('sales')->values();
        $statuses = Order::whereBetween('created_at', $range->bounds())
            ->selectRaw('status, COUNT(*) as orders, SUM(total) as amount')->groupBy('status')->toBase()->get()->keyBy('status');

        $report = (new ReportDocument('Sales Summary Report', 'SAL', signatureType: 'sales'))
            ->stat('Paid orders', $lines->unique('order_id')->count())
            ->stat('Pieces sold', $lines->sum('quantity'))
            ->stat('Sales before discounts', $gross, 'money')
            ->stat('Discounts', -$discounts, 'money')
            ->stat('Net sales', $gross - $discounts, 'money')
            ->finding($categories->isEmpty() ? 'No paid order was claimed in this period.' : "{$categories[0]['category']} is the strongest category with " . Format::value($categories[0]['share'], 'percent') . ' of the sales.');

        return $this->warnAboutUnpaidClaims($report, $range)
            ->table('Sales per category', [
                'category' => ['Category', 'text', 36],
                'orders' => ['Orders', 'number', 13],
                'units' => ['Pieces', 'number', 13],
                'share' => ['Share', 'percent', 14],
                'sales' => ['Sales', 'money', 24],
            ], $categories, ['units' => $lines->sum('quantity'), 'sales' => $gross])
            ->table('Orders placed in this period', [
                'status' => ['Status', 'status', 50],
                'orders' => ['Orders', 'number', 20],
                'amount' => ['Order value', 'money', 30],
            ], collect(ReportFilters::ORDER_STATUSES)->map(fn (string $status) => [
                'status' => $status,
                'orders' => $statuses[$status]->orders ?? 0,
                'amount' => $statuses[$status]->amount ?? 0,
            ]), ['orders' => $statuses->sum('orders')])
            ->note(RevenueService::RULE)
            ->note('The second table shows the value of all orders that were placed, which is not revenue.');
    }

    public function rentals(ReportFilters $filters): ReportDocument
    {
        $payments = Payment::with('availability.facility')->where('status', 'completed')
            ->whereBetween('created_at', $filters->range->bounds())
            ->when($filters->facility, fn ($query, $facility) => $query->whereRelation('availability', 'facility_id', $facility->id))
            ->orderBy('created_at')->get();
        $total = $payments->sum('total_price');
        $rows = $payments->groupBy(fn (Payment $payment) => $payment->created_at->format('Y-m') . '|' . ($payment->availability->facility->name ?? 'Deleted facility'))
            ->map(fn (Collection $group, string $key) => [
                'month' => $group[0]->created_at->format('F Y'),
                'facility' => explode('|', $key, 2)[1],
                'reservations' => $group->count(),
                'average' => $group->avg('total_price'),
                'revenue' => $group->sum('total_price'),
            ])->toBase()->values();
        $best = $payments->groupBy(fn (Payment $payment) => $payment->availability->facility->name ?? 'Deleted facility')->map->sum('total_price')->sortDesc();

        return (new ReportDocument('Rental Revenue Summary Report', 'RNT', 'facility', 'sales'))
            ->stat('Completed reservations', $payments->count())
            ->stat('Rental revenue', $total, 'money')
            ->stat('Average per reservation', $payments->avg('total_price') ?? 0, 'money')
            ->finding($best->isEmpty() ? 'No reservation of this period is completed.' : "{$best->keys()->first()} earned " . Format::value($best->first(), 'money') . ', the most of all facilities.')
            ->table('Rental revenue per month and facility', [
                'month' => ['Month', 'text', 22],
                'facility' => ['Facility', 'text', 28],
                'reservations' => ['Reservations', 'number', 14],
                'average' => ['Average', 'money', 17],
                'revenue' => ['Revenue', 'money', 19],
            ], $rows, ['reservations' => $payments->count(), 'revenue' => $total])
            ->note('Only completed reservations count as revenue. They are counted on the day they were booked.');
    }

    public function transactions(ReportFilters $filters): ReportDocument
    {
        $rows = collect();

        if ($filters->type !== 'reservation') {
            $rows = Order::with(['user', 'transaction'])->whereBetween('created_at', $filters->range->bounds())->get()
                ->map(function (Order $order) {
                    $paid = $order->transaction?->status === 'paid';

                    return [
                        'date' => $order->created_at,
                        'reference' => "Order #{$order->id}",
                        'type' => 'Product order',
                        'customer' => $order->user->name ?? null,
                        'status' => $order->status,
                        'payment' => $paid ? 'paid' : 'unpaid',
                        'amount' => (float) $order->total,
                        'earned' => $paid && $order->status === 'pickedup' ? (float) $order->total : 0.0,
                    ];
                })->toBase();
        }

        if ($filters->type !== 'order') {
            $rows = $rows->concat(Payment::with(['user', 'availability.facility'])->whereBetween('created_at', $filters->range->bounds())->get()
                ->map(fn (Payment $payment) => [
                    'date' => $payment->created_at,
                    'reference' => "Reservation #{$payment->id}",
                    'type' => $payment->availability->facility->name ?? 'Facility rental',
                    'customer' => $payment->user->name ?? null,
                    'status' => $payment->status,
                    'payment' => $payment->status === 'completed' ? 'paid' : 'unpaid',
                    'amount' => (float) $payment->total_price,
                    'earned' => $payment->status === 'completed' ? (float) $payment->total_price : 0.0,
                ])->toBase());
        }

        $rows = $rows->when($filters->payment, fn (Collection $all, $payment) => $all->where('payment', $payment))->sortByDesc('date')->values();

        return $this->warnAboutUnpaidClaims((new ReportDocument('Transaction History Report', 'TRX', signatureType: 'sales', landscape: true))
            ->stat('Transactions', $rows->count())
            ->stat('Paid', $rows->where('payment', 'paid')->count())
            ->stat('Total value', $rows->sum('amount'), 'money')
            ->stat('Revenue', $rows->sum('earned'), 'money')
            ->finding($rows->isEmpty() ? 'There is no transaction in this period.' : Format::value($rows->where('payment', 'paid')->count() / $rows->count() * 100, 'percent') . ' of the transactions are paid.'), $filters->range, $filters->type !== 'reservation')
            ->table('Transactions', [
                'date' => ['Date', 'datetime', 15],
                'reference' => ['Reference', 'text', 14],
                'type' => ['Type', 'text', 15],
                'customer' => ['Customer', 'text', 20],
                'status' => ['Status', 'status', 10],
                'payment' => ['Payment', 'status', 8],
                'amount' => ['Value', 'money', 9],
                'earned' => ['Revenue', 'money', 9],
            ], $rows, ['amount' => $rows->sum('amount'), 'earned' => $rows->sum('earned')])
            ->note('The date is the day the order or reservation was made. A completed reservation counts as paid.')
            ->note(RevenueService::RULE);
    }

    public function paymentStatus(ReportFilters $filters): ReportDocument
    {
        $bounds = $filters->range->bounds();
        $orders = Order::with('transaction')->whereBetween('created_at', $bounds)->get();
        $isPaid = fn (Order $order) => $order->transaction?->status === 'paid';
        $line = fn (string $what, string $payment, Collection $rows, string $column) => [
            'what' => $what,
            'payment' => $payment,
            'count' => $rows->count(),
            'amount' => (float) $rows->sum($column),
        ];

        $orderRows = collect([
            $line('Claimed', 'paid', $orders->where('status', 'pickedup')->filter($isPaid), 'total'),
            $line('Claimed', 'unpaid', $orders->where('status', 'pickedup')->reject($isPaid), 'total'),
            $line('Reserved, not claimed yet', 'unpaid', $orders->where('status', 'reserved'), 'total'),
            $line('Cancelled', 'unpaid', $orders->where('status', 'canceled'), 'total'),
        ]);
        $payments = Payment::whereBetween('created_at', $bounds)->get(['status', 'total_price']);
        $paymentRows = collect(['completed' => 'paid', 'reserved' => 'unpaid', 'pending' => 'unpaid', 'canceled' => 'unpaid'])
            ->map(fn (string $payment, string $status) => $line(Format::status($status), $payment, $payments->where('status', $status), 'total_price'))->values();
        $addons = AddonPayment::whereBetween('created_at', $bounds)->get();
        $addonRows = collect(['paid', 'downpayment', 'unpaid', 'refunded', 'forfeit'])->map(fn (string $status) => [
            'what' => 'Refundable add-on',
            'payment' => $status,
            'count' => $addons->where('status', $status)->count(),
            'amount' => (float) $addons->where('status', $status)->sum($status === 'downpayment' ? 'downpayment_amount' : 'total'),
        ]);
        $open = $orderRows[1]['amount'] + $orderRows[2]['amount'] + $paymentRows[1]['amount'] + $paymentRows[2]['amount'];
        $columns = [
            'what' => ['State', 'text', 40],
            'payment' => ['Payment', 'status', 20],
            'count' => ['Count', 'number', 15],
            'amount' => ['Amount', 'money', 25],
        ];
        $totals = fn (Collection $rows) => ['count' => $rows->sum('count'), 'amount' => $rows->sum('amount')];

        return $this->warnAboutUnpaidClaims((new ReportDocument('Payment Status Summary Report', 'PAY', signatureType: 'sales'))
            ->stat('Paid', $orderRows[0]['amount'] + $paymentRows[0]['amount'], 'money')
            ->stat('Outstanding', $open, 'money')
            ->stat('Cancelled', $orderRows[3]['amount'] + $paymentRows[3]['amount'], 'money'), $filters->range)
            ->finding($open > 0 ? Format::value($open, 'money') . ' is still expected from open orders and reservations.' : 'Nothing is outstanding.')
            ->table('Product orders', $columns, $orderRows, $totals($orderRows))
            ->table('Facility reservations', $columns, $paymentRows, $totals($paymentRows))
            ->table('Add-on payments', $columns, $addonRows, $totals($addonRows))
            ->note('Orders and reservations are counted on the day they were made. Add-on payments are deposits and never part of the revenue.');
    }

    private function revenue(DateRange $range, string $unit, string $title, string $code): ReportDocument
    {
        $rows = $this->revenue->series($range, $unit);
        $total = $rows->sum('total');
        $best = $rows->sortByDesc('total')->first();
        $active = $rows->where('total', '>', 0);
        $names = ['day' => 'Day', 'week' => 'Week', 'month' => 'Month', 'year' => 'Year'];

        return $this->warnAboutUnpaidClaims((new ReportDocument($title, $code, signatureType: 'sales'))
            ->stat('Total revenue', $total, 'money')
            ->stat('Product sales', $rows->sum('products'), 'money')
            ->stat('Facility rentals', $rows->sum('rentals'), 'money')
            ->stat("Average per $unit with revenue", $active->avg('total') ?? 0, 'money')
            ->finding($total > 0 ? "{$best['label']} was the best $unit with " . Format::value($best['total'], 'money') . '.' : 'No revenue was recorded in this period.')
            ->finding($total > 0 ? 'Facility rentals make up ' . Format::value($rows->sum('rentals') / $total * 100, 'percent') . ' of the revenue.' : null), $range)
            ->chart('stacked', $rows->pluck('label')->all(), ['Product sales' => $rows->pluck('products'), 'Facility rentals' => $rows->pluck('rentals')], 'money')
            ->table("Revenue per $unit", [
                'label' => [$names[$unit], 'text', 24],
                'orders' => ['Orders', 'number', 10],
                'products' => ['Product sales', 'money', 18],
                'reservations' => ['Rentals', 'number', 10],
                'rentals' => ['Rental revenue', 'money', 19],
                'total' => ['Total', 'money', 19],
            ], $rows, [
                'orders' => $rows->sum('orders'),
                'products' => $rows->sum('products'),
                'reservations' => $rows->sum('reservations'),
                'rentals' => $rows->sum('rentals'),
                'total' => $total,
            ])
            ->note(RevenueService::RULE)
            ->note(self::DATE_NOTE);
    }

    private function warnAboutUnpaidClaims(ReportDocument $report, DateRange $range, bool $when = true): ReportDocument
    {
        $claims = $when ? $this->revenue->claimedWithoutPayment($range) : null;

        return $report->finding($claims?->orders
            ? Format::count($claims->orders, 'claimed order') . ' worth ' . Format::value($claims->amount, 'money') . ' ' . ($claims->orders == 1 ? 'has' : 'have') . ' no payment on record and ' . ($claims->orders == 1 ? 'is' : 'are') . ' not counted as revenue.'
            : null);
    }
}
