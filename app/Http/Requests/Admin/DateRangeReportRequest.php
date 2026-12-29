<?php

namespace App\Http\Requests\Admin;

use Carbon\Carbon;

/**
 * Downloads of the reports that are made for a custom date range.
 */
class DateRangeReportRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ];
    }

    /**
     * Without an end date the report runs until today.
     */
    public function range(): array
    {
        return [Carbon::parse($this->start_date)->startOfDay(), Carbon::parse($this->end_date)->endOfDay()];
    }
}
