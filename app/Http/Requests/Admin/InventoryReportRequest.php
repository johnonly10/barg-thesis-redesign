<?php

namespace App\Http\Requests\Admin;

class InventoryReportRequest extends ReportFilterRequest
{
    protected string $reportRoute = 'admin.report-inventory';

    public function rules(): array
    {
        return [
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'today' => 'nullable|boolean',
            'stock_status' => 'nullable|string|in:instock,outofstock,reorder',
        ];
    }

    /**
     * @return array{?string, ?string}
     */
    public function dates(): array
    {
        return $this->input('today') == '1'
            ? [today()->toDateString(), today()->toDateString()]
            : [$this->input('start_date'), $this->input('end_date')];
    }
}
