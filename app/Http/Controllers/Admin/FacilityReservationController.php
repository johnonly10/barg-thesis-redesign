<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ActionNotAllowedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAddonPaymentRequest;
use App\Http\Requests\Admin\UpdateQualificationRequest;
use App\Http\Requests\Admin\UpdateReservationStatusRequest;
use App\Models\Payment;
use App\Services\Admin\AddonPaymentService;
use App\Services\Admin\ReservationManagementService;
use Illuminate\Http\Request;

class FacilityReservationController extends Controller
{
    public function __construct(private ReservationManagementService $reservations) {}

    public function index(Request $request)
    {
        $reservations = $this->reservations->paginate(
            $request->only(['search', 'status', 'date_from', 'date_to', 'facility', 'sort_by'])
        );

        if ($request->ajax()) {
            return response()->json([
                'reservations' => view('admin.facilities.reservations.partials.table', compact('reservations'))->render(),
                'pagination' => view('admin.facilities.reservations.partials.pagination', compact('reservations'))->render(),
                'count' => $reservations->total(),
            ]);
        }

        return view('admin.facilities.reservations.index', [
            'reservations' => $reservations,
            'facilities' => $this->reservations->reservedFacilities(),
            'totals' => $this->reservations->countByStatus(),
        ]);
    }

    public function show(string $id)
    {
        return view('admin.facilities.reservations.show', ['reservation' => $this->reservations->details($id)]);
    }

    public function update(UpdateReservationStatusRequest $request, Payment $reservation)
    {
        try {
            $this->reservations->updateStatus(
                $reservation,
                $request->validated('status'),
                $request->validated('cancellation_reason'),
                $request->user()
            );
        } catch (ActionNotAllowedException $e) {
            throw $e;
        } catch (\Exception $e) {
            report($e);

            return response()->json(['error' => 'Failed to update reservation status. Please try again.'], 500);
        }

        return response()->json([
            'message' => 'Status updated successfully',
            'new_status' => $reservation->status,
            'available_next_statuses' => $reservation->nextStatuses(),
            'is_canceled_by_forfeit' => false,
        ]);
    }

    public function updateQualification(UpdateQualificationRequest $request)
    {
        try {
            $result = $this->reservations->updateQualification($request->qualification(), $request->validated('status'));
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'error' => 'An error occurred while updating qualification approval.',
                'message' => $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Qualification approval status updated successfully',
            'qualification_status' => $request->validated('status'),
        ] + $result);
    }

    public function updateAddonPayment(UpdateAddonPaymentRequest $request, AddonPaymentService $payments)
    {
        try {
            $result = $payments->update($request->addonPayment(), $request->status, $request->payment_received ?? 0);
        } catch (ActionNotAllowedException $e) {
            throw $e;
        } catch (\Exception $e) {
            report($e);

            return response()->json(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()], 500);
        }

        return response()->json(['success' => true] + $result);
    }
}
