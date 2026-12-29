<?php

namespace App\Services\Admin;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Facility;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\QualificationApproval;
use App\Models\StockMovement;
use App\Services\Admin\Reports\RevenueService;
use App\Support\Reports\DateRange;
use App\Support\Reports\ReportFormat;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Figures, charts and lists of the admin dashboard. Everything comes from the database.
 */
class DashboardService
{
    private const RESERVATION_STATUSES = ['pending', 'reserved', 'completed', 'canceled'];

    public function __construct(
        private RevenueService $revenue,
        private InventoryService $inventory,
        private FacilityUsageService $usage,
    ) {}

    public function data(DateRange $range, ?string $unit): array
    {
        $items = $this->inventory->items();
        $unit = in_array($unit, ['day', 'week', 'month', 'year'], true) ? $unit : $range->unit();

        // A chart with more bars than this cannot be read.
        if ($unit === 'day' && $range->days() > 92) {
            $unit = $range->unit();
        }

        return [
            'range' => $range,
            'unit' => $unit,
            'revenue' => $this->comparedRevenue($range),
            'stock' => $this->stock($items),
            'counts' => [
                'products' => Product::where('archived', 0)->count(),
                'categories' => Category::count(),
                'facilities' => Facility::where('archived', 0)->count(),
                'maintenance' => Facility::where('archived', 0)->where('status', 'maintenance')->count(),
            ],
            'reservations' => $statuses = $this->reservationStatuses($range),
            'charts' => [
                'revenue' => $this->revenueChart($range, $unit),
                'sellers' => $this->topSellers($range),
                'inventory' => $this->inventoryByCategory($items),
                'reservations' => $this->reservationTrend($range, $unit),
                'facilities' => $this->mostReserved($range),
                'statuses' => [
                    'labels' => array_map(ReportFormat::status(...), array_keys($statuses)),
                    'values' => array_values($statuses),
                ],
            ],
            'pending' => $this->pendingActions($items),
            'attention' => $items->where('level', '!=', 'instock')->sortBy('quantity')->take(8)->values(),
            'orders' => Order::with(['user', 'transaction'])->withSum('orderItems as pieces', 'quantity')->latest()->take(6)->get(),
            'latestReservations' => $this->usage->query()->latest()->take(6)->get()->each($this->usage->attachStay(...)),
            'activity' => $this->activity(),
        ];
    }

    private function comparedRevenue(DateRange $range): array
    {
        $current = $this->revenue->totals($range);
        $previous = $this->revenue->totals($range->previous())['total'];

        return $current + [
            'previous' => $previous,
            'growth' => $previous > 0 ? ($current['total'] - $previous) / $previous * 100 : null,
            'month' => $this->revenue->totals(DateRange::preset('month'))['total'],
            'unpaidClaims' => $this->revenue->claimedWithoutPayment(),
        ];
    }

    private function stock(Collection $items): array
    {
        return [
            'value' => $items->sum('value'),
            'pieces' => $items->sum('quantity'),
            'low' => $items->where('level', 'reorder')->count(),
            'out' => $items->where('level', 'outofstock')->count(),
        ];
    }

    /** Reservations made in the range, per status. */
    private function reservationStatuses(DateRange $range): array
    {
        $counts = Payment::whereBetween('created_at', $range->bounds())->groupBy('status')
            ->selectRaw('status, COUNT(*) as total')->pluck('total', 'status');

        return collect(self::RESERVATION_STATUSES)->mapWithKeys(fn ($status) => [$status => (int) ($counts[$status] ?? 0)])->all();
    }

    private function revenueChart(DateRange $range, string $unit): array
    {
        $rows = $this->revenue->series($range, $unit);

        return [
            'labels' => $rows->pluck('label')->all(),
            'products' => $rows->pluck('products')->all(),
            'rentals' => $rows->pluck('rentals')->all(),
        ];
    }

    private function topSellers(DateRange $range): array
    {
        $sales = $this->inventory->salesByProduct($range)->sortByDesc('units')->take(8);
        $names = Product::whereIn('id', $sales->pluck('product_id'))->pluck('name', 'id');

        return [
            'labels' => $sales->map(fn ($row) => $names[$row->product_id] ?? 'Deleted product')->values()->all(),
            'units' => $sales->pluck('units')->all(),
            'revenue' => $sales->pluck('revenue')->all(),
        ];
    }

    private function inventoryByCategory(Collection $items): array
    {
        $values = $items->groupBy('category')->map->sum('value')->filter()->sortDesc();
        $top = $values->take(7);

        if ($values->count() > 7) {
            $top->put('Other categories', $values->slice(7)->sum());
        }

        return ['labels' => $top->keys()->all(), 'values' => $top->values()->all()];
    }

    /** Reservations by the day they were made, cancelled ones apart. */
    private function reservationTrend(DateRange $range, string $unit): array
    {
        $rows = Payment::whereBetween('created_at', $range->bounds())->get(['created_at', 'status'])
            ->groupBy(fn (Payment $payment) => CarbonImmutable::parse($payment->created_at)->startOf($unit)->toDateString());
        $labels = $kept = $canceled = [];

        for ($start = $range->from->startOf($unit); $start->lte($range->to); $start = $start->add(1, $unit)) {
            $bucket = $rows->get($start->toDateString(), collect());
            $labels[] = $start->format(['day' => 'M j', 'week' => 'M j', 'month' => 'M Y', 'year' => 'Y'][$unit]);
            $canceled[] = $lost = $bucket->where('status', 'canceled')->count();
            $kept[] = $bucket->count() - $lost;
        }

        return compact('labels', 'kept', 'canceled');
    }

    private function mostReserved(DateRange $range): array
    {
        $counts = Payment::join('availabilities', 'availabilities.id', '=', 'payments.availability_id')
            ->join('facilities', 'facilities.id', '=', 'availabilities.facility_id')
            ->where('payments.status', '!=', 'canceled')
            ->whereBetween('payments.created_at', $range->bounds())
            ->groupBy('facilities.id', 'facilities.name')
            ->selectRaw('facilities.name, COUNT(*) as total')
            ->orderByDesc('total')->take(8)->toBase()->get();

        return ['labels' => $counts->pluck('name')->all(), 'values' => $counts->pluck('total')->map(fn ($total) => (int) $total)->all()];
    }

    /** Things that wait for an admin. Each has a page where it can be handled. */
    private function pendingActions(Collection $items): array
    {
        $today = today()->toDateString();

        return array_values(array_filter([
            ['count' => Payment::where('status', 'pending')->count(), 'text' => 'reservations wait for a decision', 'icon' => 'icon-calendar', 'url' => route('admin.facilities.reservations', ['status' => 'pending'])],
            ['count' => QualificationApproval::where('status', 'pending')->whereHas('availability.payments', fn ($payment) => $payment->where('status', 'pending'))->count(), 'text' => 'qualifications need a check', 'icon' => 'icon-file-text', 'url' => route('admin.facilities.reservations', ['status' => 'pending'])],
            ['count' => Order::where('status', 'reserved')->whereDate('reservation_date', $today)->count(), 'text' => 'orders are picked up today', 'icon' => 'icon-shopping-bag', 'url' => route('admin.orders', ['order_status' => 'reserved', 'date_type' => 'reservation_date', 'date_from' => $today, 'date_to' => $today])],
            ['count' => Order::where('status', 'reserved')->whereDate('reservation_date', '<', $today)->count(), 'text' => 'orders were not picked up in time', 'icon' => 'icon-clock', 'url' => route('admin.orders', ['order_status' => 'reserved'])],
            ['count' => $items->where('level', 'outofstock')->count(), 'text' => 'items are out of stock', 'icon' => 'icon-package', 'url' => route('admin.products', ['stock_status' => 'outofstock'])],
            ['count' => Contact::doesntHave('replies')->count(), 'text' => 'messages have no reply', 'icon' => 'icon-mail', 'url' => route('admin.contacts')],
        ], fn (array $action) => $action['count'] > 0));
    }

    /** Latest changes in the shop and the facilities, the newest first. */
    private function activity(): Collection
    {
        $stock = StockMovement::with(['product', 'variant', 'user'])->where('type', '!=', 'opening')->latest()->latest('id')->take(10)->get()
            ->map(fn (StockMovement $row) => [
                'at' => $row->created_at,
                'icon' => 'icon-package',
                'title' => $row->typeLabel() . ': ' . $row->itemName(),
                'text' => ReportFormat::value($row->change, 'change') . ' pieces, now ' . number_format($row->quantity_after),
                'by' => $row->user->name ?? 'System',
                'url' => $row->product ? route('admin.products.show', $row->product_id) : null,
            ])->toBase();
        $orders = Order::with('updatedBy')->whereNotNull('updated_by')->latest('updated_at')->take(10)->get()
            ->map(fn (Order $order) => [
                'at' => $order->updated_at,
                'icon' => 'icon-shopping-cart',
                'title' => "Order #{$order->id} " . strtolower(ReportFormat::status($order->status)),
                'text' => ReportFormat::value($order->total, 'money'),
                'by' => $order->updatedBy->name ?? 'System',
                'url' => route('admin.order.details', ['order_id' => $order->id]),
            ])->toBase();
        $reservations = Payment::with(['updatedBy', 'availability.facility'])->whereNotNull('updated_by')->latest('updated_at')->take(10)->get()
            ->map(fn (Payment $payment) => [
                'at' => $payment->updated_at,
                'icon' => 'icon-calendar',
                'title' => "Reservation #{$payment->id} " . strtolower(ReportFormat::status($payment->status)),
                'text' => $payment->availability->facility->name ?? '',
                'by' => $payment->updatedBy->name ?? 'System',
                'url' => route('admin.facilities.reservations.show', $payment->id),
            ])->toBase();

        return $stock->concat($orders)->concat($reservations)->sortByDesc('at')->take(8)->values();
    }
}
