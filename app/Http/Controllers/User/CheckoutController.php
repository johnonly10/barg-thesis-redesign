<?php

namespace App\Http\Controllers\User;

use App\Helpers\TimeSlotHelper;
use App\Http\Controllers\Concerns\RequiresCompleteProfile;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Shared\EventRecorder;
use App\Services\User\CartService;
use App\Services\User\OrderPlacementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class CheckoutController extends Controller
{
    use RequiresCompleteProfile;

    public function __construct(
        private CartService $cart,
        private OrderPlacementService $orders,
        private EventRecorder $events,
    ) {}

    public function show()
    {
        $user = Auth::user()->load('course.college');

        if (is_null($user->email_verified_at)) {
            return redirect()->route('verification.notice')
                ->with('error', 'Please verify your email before checking out.');
        }

        if ($redirect = $this->redirectIfProfileIncomplete($user)) {
            return $redirect;
        }

        $summary = $this->cart->summary($user);

        if ($this->cart->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('warning', 'Your cart is empty. Add items before checking out.');
        }

        $this->events->record('checkout_start', details: ['value' => $summary['total']]);

        return view('user.checkout.index', [
            'user' => $user,
            'timeSlots' => TimeSlotHelper::time(),
            'items' => $this->cart->items(),
            'summary' => $summary,
        ]);
    }

    public function store(Request $request)
    {
        try {
            $order = $this->orders->place(
                $request->user(),
                $request->input('reservation_date'),
                $request->input('time_slot'),
                $request->input('shown_total'),
            );
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to place order. ' . $e->getMessage());
        }

        $this->events->record('purchase', details: ['value' => (float) $order->total, 'transaction_id' => $order->id]);

        return redirect()->route('cart.order.confirmation');
    }

    public function confirmation()
    {
        if (! Session::has('order_id')) {
            return redirect()->route('cart.index');
        }

        return view('user.checkout.confirmation', ['order' => Order::with('orderItems.product', 'discounts')->find(Session::get('order_id'))]);
    }

    public function availableSlots(Request $request)
    {
        // Without a valid day nothing is taken.
        $date = validator($request->query(), ['date' => 'required|date_format:Y-m-d'])->valid()['date'] ?? null;

        return response()->json($this->orders->remainingSlots($date));
    }
}
