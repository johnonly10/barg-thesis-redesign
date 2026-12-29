<?php

namespace App\Http\Requests\Admin;

use Carbon\Carbon;
use Illuminate\Contracts\Validation\Validator;

/**
 * Base of the report filters. Report pages return to themselves when a filter is
 * invalid, downloads return to the page they were opened from.
 */
abstract class ReportFilterRequest extends AdminRequest
{
    /** Page to return to when a download is requested with invalid filters. */
    protected string $reportRoute;

    protected function getRedirectUrl(): string
    {
        return $this->routeIs($this->reportRoute) ? parent::getRedirectUrl() : route($this->reportRoute);
    }

    /**
     * Both dates are optional, but they have to be in order when both are given.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isEmpty() && $this->start_date && $this->end_date
                    && Carbon::parse($this->end_date)->lt(Carbon::parse($this->start_date))) {
                    $validator->errors()->add('end_date', 'The end date must be after or equal to the start date.');
                }
            },
        ];
    }
}
