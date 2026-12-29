<?php

namespace App\Http\Requests\Admin;

class ProductListReportRequest extends ReportFilterRequest
{
    protected string $reportRoute = 'admin.report.product-list';

    public function rules(): array
    {
        return ['category' => 'nullable|exists:categories,id'];
    }
}
