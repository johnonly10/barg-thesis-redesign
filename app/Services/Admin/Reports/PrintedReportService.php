<?php

namespace App\Services\Admin\Reports;

use App\Models\Category;
use App\Models\Payment;
use App\Support\Reports\ReportDocument;
use App\Support\Reports\ReportFormat as Format;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Printed versions of the classic report pages (sales, products, users and statements).
 */
class PrintedReportService
{
    private const SALES_COLUMNS = [
        'total' => ['All orders', 'money', 16],
        'reserved' => ['Reserved', 'money', 16],
        'pickedup' => ['Claimed', 'money', 16],
        'canceled' => ['Cancelled', 'money', 16],
        'remarks' => ['Remarks', 'text', 16],
    ];

    private const ORDER_VALUE_NOTE = 'The amounts are the value of the orders, by the day they were placed. Reserved and cancelled orders are not revenue.';

    /**
     * Totals of a year, a month and a week.
     *
     * @param  array  $totals  label => row with the Total… columns
     */
    public function sales(array $totals): ReportDocument
    {
        $first = reset($totals);

        return (new ReportDocument('Sales Report', 'SLS', signatureType: 'sales'))
            ->period(implode(' · ', array_keys($totals)))
            ->stat('Orders of the year', $first->TotalAmount, 'money')
            ->stat('Claimed', $first->TotalPickedUpAmount, 'money')
            ->stat('Reserved', $first->TotalReservedAmount, 'money')
            ->stat('Cancelled', $first->TotalCanceledAmount, 'money')
            ->finding($first->TotalAmount > 0 ? Format::value($first->TotalPickedUpAmount / $first->TotalAmount * 100, 'percent') . ' of the order value of the year was claimed and ' . Format::value($first->TotalCanceledAmount / $first->TotalAmount * 100, 'percent') . ' was cancelled.' : 'No order was placed in this year.')
            ->table('Order value', ['label' => ['Period', 'text', 20]] + self::SALES_COLUMNS, array_map(
                fn (string $label, object $row) => ['label' => $label] + $this->salesRow($row),
                array_keys($totals),
                $totals
            ))
            ->note(self::ORDER_VALUE_NOTE);
    }

    public function salesByDate(array $data, Carbon $from, Carbon $to): ReportDocument
    {
        $rows = collect($data['dates'])->map(fn (string $date, int $index) => [
            'date' => $date,
            'total' => $data['total_sales'][$index],
            'reserved' => $data['reserved_sales'][$index],
            'pickedup' => $data['pickedup_sales'][$index],
            'canceled' => $data['canceled_sales'][$index],
            'remarks' => ' ',
        ]);
        $best = $rows->sortByDesc('total')->first();

        return (new ReportDocument('Sales by Date Report', 'SLD', signatureType: 'sales'))
            ->period($this->period($from, $to))
            ->stat('Orders', $data['total_orders'])
            ->stat('Order value', $rows->sum('total'), 'money')
            ->stat('Claimed', $rows->sum('pickedup'), 'money')
            ->stat('Cancelled', $rows->sum('canceled'), 'money')
            ->finding($best ? 'Most orders by value were placed on ' . Format::value($best['date'], 'date') . ': ' . Format::value($best['total'], 'money') . '.' : 'No order was placed in this period.')
            ->table('Orders per day', ['date' => ['Date', 'date', 20]] + self::SALES_COLUMNS, $rows, $rows->isEmpty() ? [] : collect(['total', 'reserved', 'pickedup', 'canceled'])->mapWithKeys(fn ($key) => [$key => $rows->sum($key)])->all())
            ->note(self::ORDER_VALUE_NOTE);
    }

    public function users(array $registrations, Collection $recent, int $year, int $month, $week): ReportDocument
    {
        $numbers = fn (string $list) => array_map('intval', explode(',', $list));
        $monthly = $numbers($registrations['userRegistrationsByMonth']);
        $weekly = $numbers($registrations['weeklyChartData']);
        $daily = $numbers($registrations['dailyChartData']);
        $monthName = Carbon::create($year, $month)->format('F Y');
        $rows = fn (array $labels, array $values) => array_map(fn ($label, $value) => ['label' => $label, 'users' => $value ?? 0], $labels, array_slice(array_pad($values, count($labels), 0), 0, count($labels)));
        $columns = fn (string $label) => ['label' => [$label, 'text', 60], 'users' => ['Registrations', 'number', 40]];
        $months = array_map(fn (int $number) => Carbon::create($year, $number)->format('F'), range(1, 12));

        return (new ReportDocument('User Registration Report', 'USR', signatureType: 'users'))
            ->period("Year $year, details of $monthName")
            ->stat("Registrations in $year", array_sum($monthly))
            ->stat("In $monthName", array_sum($weekly))
            ->stat("In week $week", array_sum($daily))
            ->finding(array_sum($monthly) ? 'Most accounts were registered in ' . $months[array_search(max($monthly), $monthly)] . ': ' . max($monthly) . '.' : "No account was registered in $year.")
            ->table("Registrations per month in $year", $columns('Month'), $rows($months, $monthly), ['users' => array_sum($monthly)])
            ->table("Registrations per week in $monthName", $columns('Week'), $rows(array_map(fn ($number) => 'Week ' . $number, range(1, count($weekly))), $weekly), ['users' => array_sum($weekly)])
            ->table("Registrations per day in week $week", $columns('Day'), $rows(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'], $daily), ['users' => array_sum($daily)])
            ->table('Latest registrations', [
                'name' => ['Name', 'text', 36],
                'email' => ['Email', 'text', 40],
                'date' => ['Registered', 'date', 24],
            ], $recent->map(fn ($user) => ['name' => $user->name, 'email' => $user->email, 'date' => $user->created_at]));
    }

    public function usersByDate(array $data, Carbon $from, Carbon $to): ReportDocument
    {
        $rows = collect($data['dates'])->map(fn (string $date, int $index) => ['date' => $date, 'users' => (int) $data['total_users'][$index]]);

        return (new ReportDocument('User Registrations by Date Report', 'USD', signatureType: 'users'))
            ->period($this->period($from, $to))
            ->stat('Registrations', $rows->sum('users'))
            ->stat('Days with registrations', $rows->where('users', '>', 0)->count())
            ->table('Registrations per day', ['date' => ['Date', 'date', 60], 'users' => ['Registrations', 'number', 40]], $rows, ['users' => $rows->sum('users')]);
    }

    public function popularity(array $data): ReportDocument
    {
        $rows = fn (Collection $names, Collection $counts) => $names->map(fn ($name, $index) => [
            'rank' => $index + 1,
            'name' => $name ?? 'No product',
            'orders' => $counts[$index] ?? 0,
        ]);
        $columns = ['rank' => ['Rank', 'number', 12], 'name' => ['Product', 'text', 63], 'orders' => ['Times ordered', 'number', 25]];
        $most = $rows($data['mostFrequentLabels'], $data['mostFrequentData']);
        $least = $rows($data['leastBoughtLabels'], $data['leastBoughtData']);

        return (new ReportDocument('Most and Least Ordered Products Report', 'MLP', signatureType: 'product'))
            ->period('All orders')
            ->stat('Orders of the top ten', $most->sum('orders'))
            ->stat('Never ordered in the lowest ten', $least->where('orders', 0)->count())
            ->finding($most->isNotEmpty() ? "{$most[0]['name']} was ordered most often: " . Format::count($most[0]['orders'], 'time') . '.' : 'Nothing has been ordered yet.')
            ->table('Most ordered products', $columns, $most)
            ->table('Least ordered products', $columns, $least)
            ->note('Counts how often a product is part of an order, whatever the status of the order is.');
    }

    public function productList(Collection $products, ?string $categoryName): ReportDocument
    {
        $rows = $products->flatMap(function ($product) {
            $base = ['name' => $product->name, 'category' => $product->category->name ?? null, 'variant' => null, 'description' => null, 'price' => $product->price ?: null];
            $variants = $product->attributeValues->map(fn ($variant) => ['variant' => $variant->value, 'description' => $variant->description, 'price' => $variant->price ?: null] + $base)->all();

            return $variants === [] ? [$base] : ($product->price > 0 ? [['variant' => 'Base product'] + $base, ...$variants] : $variants);
        })->toBase();
        $prices = $rows->pluck('price')->filter();
        $missing = $rows->whereNull('price')->count();

        return (new ReportDocument('Product List Report', 'PRL', signatureType: 'product'))
            ->period('As of ' . now(Format::LOCAL_TIMEZONE)->format('F j, Y'))
            ->filter('Category', $categoryName ?? 'All categories')
            ->stat('Products', $products->count())
            ->stat('Prices listed', $prices->count())
            ->stat('Lowest price', $prices->min() ?? 0, 'money')
            ->stat('Highest price', $prices->max() ?? 0, 'money')
            ->finding($missing ? Format::count($missing, 'entry') . ' ' . ($missing === 1 ? 'has' : 'have') . ' no price yet.' : null)
            ->table('Products and prices', [
                'name' => ['Product', 'text', 27],
                'variant' => ['Variant', 'text', 17],
                'description' => ['Description', 'text', 22],
                'category' => ['Category', 'text', 19],
                'price' => ['Price', 'money', 15],
            ], $rows, [], 'No products were found.');
    }

    public function inventory(Collection $products, ?string $from, ?string $to, ?string $statusLabel): ReportDocument
    {
        $rows = $products->map(fn ($product) => [
            'name' => $product->name,
            'category' => $product->category->name ?? null,
            'status' => match (true) {
                $product->current_stock <= $product->outofstock_quantity => 'Out of stock',
                $product->current_stock <= $product->reorder_quantity => 'Reorder level',
                default => 'In stock',
            },
            'stock' => (int) $product->current_stock,
        ])->toBase()->values();
        $attention = $rows->where('status', '!=', 'In stock')->count();

        return (new ReportDocument('Inventory Report', 'INV'))
            ->period($from && $to ? 'Products changed from ' . $this->period(Carbon::parse($from), Carbon::parse($to)) : 'As of ' . now(Format::LOCAL_TIMEZONE)->format('F j, Y'))
            ->filter('Status', $statusLabel ?? 'All items')
            ->stat('Products', $rows->count())
            ->stat('Pieces on hand', $rows->sum('stock'))
            ->stat('Low or out of stock', $attention)
            ->finding($attention ? Format::count($attention, 'product') . ($attention === 1 ? ' needs' : ' need') . ' to be restocked.' : null)
            ->table('Stock per product', [
                'name' => ['Product', 'text', 38],
                'category' => ['Category', 'text', 28],
                'status' => ['Status', 'text', 18],
                'stock' => ['Current stock', 'number', 16],
            ], $rows, ['stock' => $rows->sum('stock')], 'There are no products matching these filters.');
    }

    public function billing(Collection $orders, float $discounts, ?string $from, ?string $to, ?string $status, ?string $categoryName): ReportDocument
    {
        $rows = $orders->flatMap(fn ($order) => $order->orderItems->map(fn ($item) => [
            'name' => $order->user->name ?? 'Deleted user',
            'product' => $item->product->name ?? 'Deleted product',
            'variant' => $item->variant?->value,
            'quantity' => $item->quantity,
            'status' => $order->status,
            'total' => $item->price * $item->quantity,
            'remarks' => ' ',
        ])->all())->toBase();
        $total = $rows->sum('total');

        if ($discounts > 0) {
            $rows->push(['name' => 'Bundles and coupons', 'product' => ' ', 'variant' => ' ', 'quantity' => null, 'status' => ' ', 'total' => -$discounts, 'remarks' => ' ']);
        }

        return (new ReportDocument($categoryName ? "Sales of $categoryName" : 'Sales Statement', 'BIL', signatureType: 'sales'))
            ->period($from && $to ? 'Pick-up dates ' . $this->period(Carbon::parse($from), Carbon::parse($to)) : 'All pick-up dates')
            ->filter('Category', $categoryName ?? 'All categories')
            ->filter('Order status', $status ? Format::status($status) : 'All statuses')
            ->stat('Orders', $orders->count())
            ->stat('Pieces', $rows->sum('quantity'))
            ->stat('Discounts', $discounts, 'money')
            ->stat('Total', $total - $discounts, 'money')
            ->finding($status || $orders->isEmpty() ? null : 'Claimed orders make up ' . Format::value($orders->where('status', 'pickedup')->count() / $orders->count() * 100, 'percent') . ' of the orders in this statement.')
            ->table('Ordered items', [
                'name' => ['Name', 'text', 20],
                'product' => ['Product', 'text', 20],
                'variant' => ['Variant', 'text', 12],
                'quantity' => ['Qty', 'number', 7],
            ] + ($status ? [] : ['status' => ['Status', 'status', 12]]) + [
                'total' => ['Total', 'money', 15],
                'remarks' => ['Remarks', 'text', 14],
            ], $rows, ['total' => $total - $discounts])
            ->note($status === 'pickedup' ? 'Only claimed orders are listed.' : 'The total includes every listed order, also orders that are reserved or cancelled. It is not the revenue.');
    }

    public function facilityStatement(Collection $payments, ?string $from, ?string $to, ?string $facilityName, ?string $status): ReportDocument
    {
        $completed = $payments->where('status', 'completed')->sum('total_price');
        $showsStatus = $payments->pluck('status')->unique()->count() !== 1;

        return (new ReportDocument('Facility Sales Report', 'FBS', 'facility', 'sales'))
            ->period(match (true) {
                (bool) ($from && $to) => $this->period(Carbon::parse($from), Carbon::parse($to)),
                (bool) $from => 'From ' . Carbon::parse($from)->format('F j, Y'),
                (bool) $to => 'Until ' . Carbon::parse($to)->format('F j, Y'),
                default => 'All dates',
            })
            ->filter('Facility', $facilityName ?? 'All facilities')
            ->filter('Status', $status ? Format::status($status) : ($showsStatus ? 'All statuses' : Format::status($payments->first()->status)))
            ->stat('Reservations', $payments->count())
            ->stat('Total amount', $payments->sum('total_price'), 'money')
            ->stat('Completed (revenue)', $completed, 'money')
            ->table('Reservations', ['name' => ['Name', 'text', 25]]
                + ($facilityName ? [] : ['facility' => ['Facility', 'text', 24]])
                + ['dates' => ['Reservation dates', 'text', 22]]
                + ($showsStatus ? ['status' => ['Status', 'status', 12]] : [])
                + ['total' => ['Amount', 'money', 17]], $payments->map(fn (Payment $payment) => [
                    'name' => $payment->user->name ?? 'Deleted user',
                    'facility' => $payment->availability->facility->name ?? null,
                    'dates' => $payment->date_from && $payment->date_to ? $this->period(Carbon::parse($payment->date_from), Carbon::parse($payment->date_to), 'M') : null,
                    'status' => $payment->status,
                    'total' => $payment->total_price,
                ]), ['total' => $payments->sum('total_price')])
            ->note('Only the amount of completed reservations is revenue.');
    }

    /** @param  array  $data  from FacilityReportService::pdfData() */
    public function facilitySummary(array $data): ReportDocument
    {
        return (new ReportDocument('Facility Reservation Report', 'FRS', 'facility', 'sales'))
            ->period($data['reportPeriod'])
            ->filter('Facility', $data['facilityName'])
            ->stat('Reservations', $data['totalReservations'])
            ->stat('Completed', $data['completedReservations'])
            ->stat('Pending', $data['pendingReservations'])
            ->stat('Cancelled', $data['canceledReservations'])
            ->stat('Amount reserved', $data['totalReservedAmount'], 'money')
            ->stat('Completed amount', $data['totalCompletedAmount'], 'money')
            ->stat('Cancelled amount', $data['totalCanceledAmount'], 'money')
            ->finding($data['totalReservations'] ? Format::value($data['completedReservations'] / $data['totalReservations'] * 100, 'percent') . ' of the reservations are completed.' : 'There is no reservation in this period.')
            ->table('Reservations', [
                'date' => ['Booked', 'date', 22],
                'name' => ['Name', 'text', 38],
                'status' => ['Status', 'status', 18],
                'amount' => ['Amount', 'money', 22],
            ], $data['reservations']->map(fn ($row) => [
                'date' => $row->date,
                'name' => $row->user_name,
                'status' => $row->status,
                'amount' => $row->amount,
            ]), ['amount' => $data['totalReservedAmount']])
            ->note('Only the completed amount is revenue.');
    }

    public function categoryName($categoryId): ?string
    {
        return $categoryId ? (Category::find($categoryId)->name ?? 'Unknown category') : null;
    }

    private function salesRow(object $row): array
    {
        return [
            'total' => $row->TotalAmount ?? 0,
            'reserved' => $row->TotalReservedAmount ?? 0,
            'pickedup' => $row->TotalPickedUpAmount ?? 0,
            'canceled' => $row->TotalCanceledAmount ?? 0,
            'remarks' => ' ',
        ];
    }

    private function period(Carbon $from, Carbon $to, string $month = 'F'): string
    {
        return $from->isSameDay($to)
            ? $from->format("$month j, Y")
            : $from->format($from->isSameYear($to) ? "$month j" : "$month j, Y") . ' to ' . $to->format("$month j, Y");
    }
}
