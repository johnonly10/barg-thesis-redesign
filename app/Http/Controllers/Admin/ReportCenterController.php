<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Facility;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\Admin\Reports\Center\ReportFilters;
use App\Services\Admin\Reports\ReportPrinter;
use App\Services\Concerns\PaginatesCollections;
use App\Support\Reports\ReportDocument;
use App\Support\Reports\ReportFormat;
use Illuminate\Http\Request;

/**
 * Report center: one page, one PDF and one CSV file for every report in config/reports.php.
 */
class ReportCenterController extends Controller
{
    use PaginatesCollections;

    private const ROWS_PER_PAGE = 25;

    public function __construct(private ReportPrinter $printer) {}

    public function index()
    {
        return view('admin.reports.center.index', ['groups' => config('reports')]);
    }

    public function show(Request $request, string $report)
    {
        $definition = $this->definition($report);
        [$filters, $document] = $this->build($request, $definition);

        return view('admin.reports.center.show', [
            'key' => $report,
            'definition' => $definition,
            'filters' => $filters,
            'document' => $document,
            'pages' => array_map(fn (array $section, int $index) => $this->paginateCollection(
                $section['rows'],
                self::ROWS_PER_PAGE,
                max(1, (int) $request->input('page' . ($index ?: ''), 1))
            )->setPageName('page' . ($index ?: '')), $document->sections, array_keys($document->sections)),
            'options' => $this->options($definition['filters']),
        ]);
    }

    public function pdf(Request $request, string $report)
    {
        [, $document] = $this->build($request, $this->definition($report));

        return $this->printer->stream($document, "$report-" . now(ReportFormat::LOCAL_TIMEZONE)->format('Y-m-d') . '.pdf');
    }

    public function csv(Request $request, string $report)
    {
        [, $document] = $this->build($request, $this->definition($report));

        return $this->printer->csv($document, "$report-" . now(ReportFormat::LOCAL_TIMEZONE)->format('Y-m-d') . '.csv');
    }

    /** @return array{0: ReportFilters, 1: ReportDocument} */
    private function build(Request $request, array $definition): array
    {
        $filters = ReportFilters::fromRequest($request, $definition);
        [$class, $method] = $definition['build'];

        return [$filters, $filters->describe(app($class)->$method($filters))];
    }

    private function definition(string $report): array
    {
        return collect(config('reports'))->collapse()->get($report) ?? abort(404);
    }

    /** Choices of the filters that the report uses. */
    private function options(array $filters): array
    {
        $statuses = fn (array $values) => array_combine($values, array_map(ReportFormat::status(...), $values));
        $choices = [
            'product' => ['Product', fn () => Product::where('archived', 0)->orderBy('name')->pluck('name', 'id')->all()],
            'category' => ['Category', fn () => Category::orderBy('name')->pluck('name', 'id')->all()],
            'facility' => ['Facility', fn () => Facility::orderBy('name')->pluck('name', 'id')->all()],
            'order_status' => ['Order status', fn () => $statuses(ReportFilters::ORDER_STATUSES)],
            'reservation_status' => ['Reservation status', fn () => $statuses(ReportFilters::RESERVATION_STATUSES)],
            'payment' => ['Payment status', fn () => $statuses(ReportFilters::PAYMENT_STATUSES)],
            'type' => ['Transaction type', fn () => ReportFilters::TRANSACTION_TYPES],
            'stock' => ['Stock status', fn () => $statuses(ReportFilters::STOCK_STATUSES)],
            'movement' => ['Movement', fn () => StockMovement::TYPES],
        ];

        return array_map(
            fn (array $choice) => ['label' => $choice[0], 'values' => $choice[1]()],
            array_intersect_key($choices, array_flip($filters))
        );
    }
}
