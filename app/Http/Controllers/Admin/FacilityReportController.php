<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Reports\FacilityReportService;
use App\Services\Admin\Reports\PrintedReportService;
use App\Services\Admin\Reports\ReportPrinter;
use Illuminate\Http\Request;

class FacilityReportController extends Controller
{
    public function __construct(private FacilityReportService $reports) {}

    public function index()
    {
        return view('admin.facilities.reports.facility');
    }

    public function data(Request $request)
    {
        $filter = $request->input('filter', 'monthly');

        return response()->json([
            'filter' => $filter,
            'data' => $this->reports->chart($filter, $request->input('year'), $request->input('month'), $request->input('week')),
        ]);
    }

    public function filterOptions()
    {
        return response()->json($this->reports->filterOptions());
    }

    public function summary()
    {
        return response()->json($this->reports->summary());
    }

    public function download(Request $request, PrintedReportService $documents, ReportPrinter $printer)
    {
        return $printer->download($documents->facilitySummary($this->reports->pdfData(
            $request->input('filter', 'monthly'),
            $request->input('year', now()->year),
            $request->input('month', now()->month),
            $request->input('week', 1)
        )), 'facility_reservation_report.pdf');
    }
}
