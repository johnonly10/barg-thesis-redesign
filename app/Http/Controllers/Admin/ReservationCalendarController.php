<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Services\Admin\ReservationCalendarService;
use Illuminate\Http\Request;

class ReservationCalendarController extends Controller
{
    public function index()
    {
        return view('admin.facilities.reservations.calendar', [
            'facilities' => Facility::where('archived', 0)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function data(Request $request, ReservationCalendarService $calendar)
    {
        $values = $request->validate([
            'year' => 'required|integer|between:2000,2100',
            'month' => 'required|integer|between:1,12',
            'facility' => 'nullable|integer',
            'status' => 'nullable|in:pending,reserved,completed,canceled',
        ]);

        return response()->json($calendar->month(
            (int) $values['year'],
            (int) $values['month'],
            isset($values['facility']) ? (int) $values['facility'] : null,
            $values['status'] ?? null
        ));
    }
}
