<?php

namespace App\Support\Reports;

use Illuminate\Support\Collection;

/**
 * Content of one report. The screen, the PDF and the CSV file are all made from this object,
 * so they always show the same numbers.
 */
final class ReportDocument
{
    public const OFFICES = [
        'product' => 'Office of the Director for Business Affairs and Marketing',
        'facility' => 'Production and Resource Generation Office',
    ];

    public array $filters = [];

    public array $summary = [];

    public array $findings = [];

    public array $notes = [];

    /** @var array<int, array{title: ?string, columns: array, rows: Collection, totals: array, empty: string}> */
    public array $sections = [];

    public ?array $chart = null;

    public ?string $period = null;

    /**
     * @param  string  $code  short code in the reference number
     * @param  string  $category  product or facility: decides the office and the signatures
     */
    public function __construct(
        public string $title,
        public string $code,
        public string $category = 'product',
        public string $signatureType = 'inventory',
        public bool $landscape = false,
    ) {}

    public function period(DateRange|string|null $period): self
    {
        $this->period = $period instanceof DateRange ? $period->label() : $period;

        return $this;
    }

    public function filter(string $label, ?string $value): self
    {
        if (filled($value)) {
            $this->filters[$label] = $value;
        }

        return $this;
    }

    public function stat(string $label, mixed $value, string $type = 'number'): self
    {
        $this->summary[$label] = ReportFormat::value($value ?? 0, $type);

        return $this;
    }

    public function finding(?string $text): self
    {
        if ($text) {
            $this->findings[] = $text;
        }

        return $this;
    }

    public function note(string $text): self
    {
        $this->notes[] = $text;

        return $this;
    }

    /**
     * @param  array  $columns  key => [label, type] or key => [label, type, width in percent]
     * @param  iterable  $rows  arrays with the same keys
     * @param  array  $totals  key => value of the last row
     */
    public function table(?string $title, array $columns, iterable $rows, array $totals = [], string $empty = 'No records match these filters.'): self
    {
        $this->sections[] = [
            'title' => $title,
            'columns' => array_map(fn (array $column) => [
                'label' => $column[0],
                'type' => $column[1] ?? 'text',
                'width' => $column[2] ?? null,
            ], $columns),
            'rows' => collect($rows)->values(),
            'totals' => $totals,
            'empty' => $empty,
        ];

        return $this;
    }

    /** @param  array  $series  [name => numbers] */
    public function chart(string $type, array $labels, array $series, string $format = 'number'): self
    {
        $this->chart = ['type' => $type, 'labels' => array_values($labels), 'format' => $format, 'series' => array_map(
            fn (string $name, $data) => ['name' => $name, 'data' => array_map('floatval', array_values(collect($data)->all()))],
            array_keys($series),
            $series
        )];

        return $this;
    }

    public function office(): string
    {
        return self::OFFICES[$this->category];
    }

    public function recordCount(): int
    {
        return $this->sections ? $this->sections[0]['rows']->count() : 0;
    }

    /** Printed on the document, so that a paper copy can be told apart from a later one. */
    public function reference(): string
    {
        return 'BARG-' . $this->code . '-' . now(ReportFormat::LOCAL_TIMEZONE)->format('Ymd-His');
    }
}
