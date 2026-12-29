<?php

namespace App\Http\Requests\Admin;

class BillingReportRequest extends ReportFilterRequest
{
    protected string $reportRoute = 'admin.report-statements';

    public function rules(): array
    {
        return [
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'status' => 'nullable|in:reserved,pickedup,canceled',
            'category' => 'nullable|exists:categories,id',
        ];
    }
}
