<?php

namespace App\Http\Requests\Admin;

class SalesReportRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'start_date' => 'nullable|date' . ($this->isMethod('post') ? '|required_with:end_date' : ''),
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'month' => 'nullable|integer|between:1,12',
            'year' => 'nullable|integer|min:2010|max:' . date('Y'),
            'week' => 'nullable|integer|between:1,6',
        ];
    }
}
