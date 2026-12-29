<?php

namespace App\Services\Admin\Reports;

use App\Models\Signature;
use App\Support\Reports\ReportDocument;
use App\Support\Reports\ReportFormat;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Turns a report into a PDF with the letterhead of the office, or into a CSV file.
 */
class ReportPrinter
{
    /** A longer table takes minutes to print; the totals always cover every row. */
    public const MAX_PDF_ROWS = 1500;

    public function stream(ReportDocument $report, string $fileName): Response
    {
        return $this->pdf($report)->stream($fileName);
    }

    public function download(ReportDocument $report, string $fileName): Response
    {
        return $this->pdf($report)->download($fileName);
    }

    public function csv(ReportDocument $report, string $fileName): StreamedResponse
    {
        return response()->streamDownload(function () use ($report) {
            $file = fopen('php://output', 'w');
            $write = fn (array $cells) => fputcsv($file, array_map($this->safeCell(...), $cells));

            // Excel only reads the text as UTF-8 with this mark.
            fwrite($file, "\xEF\xBB\xBF");
            $write([$report->title]);
            $write(['Period', $report->period]);
            array_walk($report->filters, fn ($value, $label) => $write([$label, $value]));

            foreach ($report->sections as $section) {
                $write([]);

                if ($section['title']) {
                    $write([$section['title']]);
                }

                $write(array_column($section['columns'], 'label'));

                foreach ($section['rows'] as $row) {
                    $write(array_map(fn ($key) => $this->csvValue($row[$key] ?? null, $section['columns'][$key]['type']), array_keys($section['columns'])));
                }
            }

            fclose($file);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function pdf(ReportDocument $report)
    {
        // Statements without filters can contain every order.
        ini_set('memory_limit', '1024M');
        set_time_limit(300);

        $signatures = $this->signatures($report);

        $pdf = Pdf::setOption(['isHtml5ParserEnabled' => true, 'isPhpEnabled' => false, 'defaultFont' => 'DejaVu Sans'])
            ->loadView('admin.pdf.report', [
                'report' => $report,
                'reference' => $reference = $report->reference(),
                'preparedBy' => Auth::user(),
                'generatedAt' => now(ReportFormat::LOCAL_TIMEZONE),
                'signatures' => $signatures,
                'maxRows' => self::MAX_PDF_ROWS,
            ])
            ->setPaper('A4', $report->landscape ? 'landscape' : 'portrait');
        $pdf->render();
        $this->addPageNumbers($pdf, $reference);

        return $pdf;
    }

    /** The number of pages is only known after the document has been laid out. */
    private function addPageNumbers($pdf, string $reference): void
    {
        $canvas = $pdf->getDomPDF()->getCanvas();
        $font = $pdf->getDomPDF()->getFontMetrics()->getFont('DejaVu Sans');
        $y = $canvas->get_height() - 30;

        $canvas->page_text(30, $y, $reference, $font, 7, [0.39, 0.45, 0.55]);
        $canvas->page_text($canvas->get_width() - 82, $y, 'Page {PAGE_NUM} of {PAGE_COUNT}', $font, 7, [0.39, 0.45, 0.55]);
    }

    private function signatures(ReportDocument $report): Collection
    {
        return Signature::where('category', $report->category)
            ->whereIn('report_type', [$report->signatureType, 'all'])
            ->where('is_active', true)
            ->where('is_archived', false)
            ->orderBy('order_by')
            ->get();
    }

    private function csvValue(mixed $value, string $type): mixed
    {
        return match (true) {
            $value === null || $value === '' => '',
            in_array($type, ['money', 'percent']) => number_format((float) $value, 2, '.', ''),
            in_array($type, ['number', 'change']) => (string) (float) $value,
            $type === 'date' => Carbon::parse($value)->toDateString(),
            $type === 'datetime' => Carbon::parse($value)->setTimezone(ReportFormat::LOCAL_TIMEZONE)->format('Y-m-d H:i'),
            default => ReportFormat::value($value, $type),
        };
    }

    /** Text that starts like a formula would be run by Excel. */
    private function safeCell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) && ! is_numeric($value) ? "'$value" : $value;
    }
}
