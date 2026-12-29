<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Reports\ConversionReportService;
use Illuminate\Http\Request;

class ConversionReportController extends Controller
{
    private const PERIODS = [7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days', 365 => 'Last 12 months'];

    public function __invoke(Request $request, ConversionReportService $report)
    {
        $days = array_key_exists((int) $request->query('days'), self::PERIODS) ? (int) $request->query('days') : 30;

        return view('admin.reports.conversions', $report->build(now()->subDays($days), now()) + [
            'periods' => self::PERIODS,
            'days' => $days,
        ]);
    }
}
