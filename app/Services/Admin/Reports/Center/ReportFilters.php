<?php

namespace App\Services\Admin\Reports\Center;

use App\Models\Category;
use App\Models\Facility;
use App\Models\Product;
use App\Models\StockMovement;
use App\Support\Reports\DateRange;
use App\Support\Reports\ReportDocument;
use App\Support\Reports\ReportFormat;
use Illuminate\Http\Request;

/**
 * Filter values of the report center. Only the filters a report declares in config/reports.php are read.
 */
final class ReportFilters
{
    public const ORDER_STATUSES = ['reserved', 'pickedup', 'canceled'];

    public const RESERVATION_STATUSES = ['pending', 'reserved', 'completed', 'canceled'];

    public const PAYMENT_STATUSES = ['paid', 'unpaid'];

    public const TRANSACTION_TYPES = ['order' => 'Product order', 'reservation' => 'Facility rental'];

    public const STOCK_STATUSES = ['instock', 'reorder', 'outofstock'];

    private function __construct(
        public DateRange $range,
        public bool $hasRange,
        public ?Product $product,
        public ?Category $category,
        public ?Facility $facility,
        public ?string $status,
        public ?string $payment,
        public ?string $type,
        public ?string $stock,
        public ?string $movement,
    ) {}

    public static function fromRequest(Request $request, array $report): self
    {
        $uses = $report['filters'];
        $has = fn (string $filter) => in_array($filter, $uses, true);
        $choice = fn (string $filter, array $allowed) => $has($filter) && in_array($request->input($filter), $allowed, true) ? $request->input($filter) : null;
        $record = fn (string $filter, string $model) => $has($filter) && is_numeric($request->input($filter)) ? $model::find($request->input($filter)) : null;

        return new self(
            DateRange::fromRequest($request, $report['range'] ?? 'year'),
            $has('dates'),
            $record('product', Product::class),
            $record('category', Category::class),
            $record('facility', Facility::class),
            $choice('order_status', self::ORDER_STATUSES) ?? $choice('reservation_status', self::RESERVATION_STATUSES),
            $choice('payment', self::PAYMENT_STATUSES),
            $choice('type', array_keys(self::TRANSACTION_TYPES)),
            $choice('stock', self::STOCK_STATUSES),
            $choice('movement', array_keys(StockMovement::TYPES)),
        );
    }

    /** Category with its subcategories. */
    public function categoryIds(): ?array
    {
        return $this->category ? [$this->category->id, ...$this->category->children()->pluck('id')] : null;
    }

    /** Write the chosen filters on the report. */
    public function describe(ReportDocument $report): ReportDocument
    {
        return $report
            ->period($this->hasRange ? $this->range : 'As of ' . now(ReportFormat::LOCAL_TIMEZONE)->format('F j, Y, g:i A'))
            ->filter('Product', $this->product?->name)
            ->filter('Category', $this->category?->name)
            ->filter('Facility', $this->facility?->name)
            ->filter('Status', $this->status ? ReportFormat::status($this->status) : null)
            ->filter('Payment', $this->payment ? ReportFormat::status($this->payment) : null)
            ->filter('Transaction type', self::TRANSACTION_TYPES[$this->type] ?? null)
            ->filter('Stock status', $this->stock ? ReportFormat::status($this->stock) : null)
            ->filter('Movement', StockMovement::TYPES[$this->movement] ?? null);
    }
}
