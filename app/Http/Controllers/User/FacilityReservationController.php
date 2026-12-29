<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\PlaceReservationRequest;
use App\Http\Requests\User\ReserveFacilityRequest;
use App\Models\Facility;
use App\Models\Payment;
use App\Models\QualificationApproval;
use App\Services\Shared\EventRecorder;
use App\Services\Shared\ReservationPeriodService;
use App\Services\Shared\ReviewService;
use App\Services\User\Reservations\ReservationAddonOverviewService;
use App\Services\User\Reservations\ReservationPlacementService;
use App\Services\User\Reservations\ReservationQuoteService;
use App\Services\User\Reservations\ReservationReceiptService;
use App\Services\User\Reservations\ReservationSummaryService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;

class FacilityReservationController extends Controller
{
    private const LIST_RELATIONS = [
        'transactionReservations.availability',
        'transactionReservations.facilityAttribute',
        'transactionReservations.price',
        'availability.facility',
        'availability.facilityAttribute',
        'updatedBy',
    ];

    public function __construct(private ReservationPeriodService $periods, private EventRecorder $events) {}

    public function index()
    {
        $payments = Auth::user()->payments()
            ->with(self::LIST_RELATIONS)
            ->whereNotIn('status', ['completed', 'canceled'])
            ->latest()
            ->paginate(10);

        $payments->each(fn (Payment $payment) => $this->periods->attachTo($payment));

        return view('user.reservations.index', compact('payments'));
    }

    public function show($payment_id, ReservationAddonOverviewService $addons, ReviewService $reviews)
    {
        $payment = Auth::user()->payments()
            ->with([
                ...self::LIST_RELATIONS,
                'transactionReservations.addonTransactions.addon',
                'transactionReservations.addonTransactions.addonReservation',
                'addonTransactions.addon',
                'addonTransactions.addonReservation',
                'addonTransactions.addonPayment',
                'availability.facility.prices',
                'paymentDetails.facility',
                'priceDiscounts.price',
                'user',
            ])
            ->find($payment_id);

        if (! $payment) {
            return redirect()->route('user.reservations')->with('error', 'Reservation not found.');
        }

        $this->periods->attachTo($payment);

        return view('user.reservations.show', [
            'payment' => $payment,
            'qualificationApproval' => QualificationApproval::where('availability_id', $payment->availability_id)
                ->where('user_id', Auth::id())
                ->first(),
            'addons' => $addons->nonRefundable($payment),
            'refundables' => $addons->refundable($payment),
            'canReview' => $payment->availability?->facility && $reviews->canReview(Auth::user(), $payment->availability->facility),
        ]);
    }

    public function history()
    {
        $payments = Auth::user()->payments()
            ->with(self::LIST_RELATIONS)
            ->whereIn('status', ['completed', 'canceled', 'reserved'])
            ->where('created_at', '>=', now()->subDays(30))
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $payments->each(fn (Payment $payment) => $this->periods->attachTo($payment));

        return view('user.reservations.history', compact('payments'));
    }

    /**
     * Price the booking form and keep it in the session until checkout.
     */
    public function reserve(ReserveFacilityRequest $request, ReservationQuoteService $quotes)
    {
        $facility = Facility::with(['facilityAttributes', 'prices', 'addons'])->where('archived', 0)->findOrFail($request->facility_id);
        $quote = $quotes->quote($request, $facility);

        if ($quote === null) {
            return back()->withErrors(['booking_type' => 'Please select a valid booking type.']);
        }

        if ($quote['initial_price'] <= 0 && $facility->prices->where('value', '<=', 0)->isEmpty()) {
            return back()->withErrors(['price_id' => 'Please select a rate and the number of persons.']);
        }

        Session::put('reservation_data', $quote);
        $this->events->record('reservation_start', $facility, ['value' => $quote['total_price']]);

        return redirect()->route('facility.checkout');
    }

    public function checkout(ReservationSummaryService $summaries, ReservationReceiptService $receipts)
    {
        $reservationData = session('reservation_data');

        if (! isset($reservationData['facility_slug'])) {
            return redirect()->route('user.facilities.index')->with('error', 'Invalid reservation data.');
        }

        $facility = Facility::with(['facilityAttributes', 'prices'])->where('slug', $reservationData['facility_slug'])->first();

        if (! $facility) {
            return redirect()->route('user.facilities.index')->with('error', 'No facility found.');
        }

        $summary = $summaries->summarize($facility, $reservationData);

        return view('user.facilities.checkout', [
            'user' => Auth::user(),
            'facility' => $facility,
            'reservationData' => $reservationData,
            'receipt' => $receipts->build($facility, $reservationData, $summary),
            'requiresDiscountProof' => $summary['requiresDiscountProof'],
        ]);
    }

    public function store(PlaceReservationRequest $request, ReservationPlacementService $reservations)
    {
        $user = $request->user();
        $data = $request->reservationData();

        if (! $data) {
            return redirect()->route('user.reservations')->with('info', 'This reservation was already sent. You can follow it here.');
        }

        $qualificationPath = null;
        $discountProofPath = null;

        try {
            $qualificationPath = $reservations->storeAttachment($request->file('qualification'), 'qualifications', time() . '_' . $user->id);
            $discountProofPath = $reservations->storeAttachment($request->file('discount_proof'), 'discount_proofs', microtime(true) . '_discount_' . $user->id);

            $payment = $reservations->place($user, $data, $qualificationPath, $discountProofPath);
        } catch (\Exception $e) {
            Storage::disk('public')->delete(array_filter([$qualificationPath, $discountProofPath]));

            return redirect()->route('user.facilities.index')->with('error', $e->getMessage());
        }

        Session::forget('reservation_data');
        $this->events->record('reservation_complete', Facility::find($data['facility_id']), ['value' => $data['total_price'] ?? 0]);

        return redirect()->route('user.reservation_details', $payment->id)
            ->with('success', 'Your reservation was sent. BaRG will check your document, and you can follow every step here.');
    }
}
