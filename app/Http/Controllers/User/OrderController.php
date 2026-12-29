<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Concerns\RequiresCompleteProfile;
use App\Http\Controllers\Controller;
use App\Services\User\OrderRebookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    use RequiresCompleteProfile;

    public function __construct(private OrderRebookingService $rebooking) {}

    public function index()
    {
        $orders = Auth::user()->orders()
            ->whereNotIn('status', ['canceled', 'pickedup'])
            ->orderBy('created_at', 'DESC')
            ->paginate(10);

        return view('user.orders.index', compact('orders'));
    }

    public function show($order_id)
    {
        $order = Auth::user()->orders()
            ->with(['user.college', 'user.course', 'orderItems.product', 'orderItems.variant', 'transaction', 'discounts'])
            ->find($order_id);

        if (! $order) {
            return redirect()->route('login');
        }

        return view('user.orders.show', [
            'order' => $order,
            'orderItems' => $order->orderItems()->orderBy('id')->paginate(12),
            'transaction' => $order->transaction,
        ]);
    }

    public function history()
    {
        $orders = Auth::user()->orders()
            ->whereIn('status', ['canceled', 'pickedup'])
            ->where('created_at', '>=', now()->subDays(30))
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('user.orders.history', compact('orders'));
    }

    /**
     * Put the items of an automatically canceled order back in the cart.
     */
    public function rebook(Request $request, $orderId)
    {
        if ($redirect = $this->redirectIfProfileIncomplete($request->user())) {
            return $redirect;
        }

        $order = $this->rebooking->findRebookable($request->user(), $orderId);

        if (! $order) {
            return redirect()->route('user.order.history')
                ->with('error', 'Order not found or not available for re-booking.');
        }

        if ($this->rebooking->wasCanceledManually($order)) {
            return redirect()->route('user.order.details', $orderId)
                ->with('error', 'This order cannot be re-booked as it was manually canceled.');
        }

        if (! $order->canceled_date) {
            return redirect()->route('user.order.history')->with('error', 'This order cannot be re-booked.');
        }

        if ($this->rebooking->hasExpired($order)) {
            return redirect()->route('user.order.details', $orderId)
                ->with('error', 'The re-booking period has expired. This order was canceled more than 24 hours ago.');
        }

        try {
            $result = $this->rebooking->fillCart($order);
        } catch (\Exception $e) {
            Log::error('Rebook order failed', [
                'order_id' => $orderId,
                'user_id' => $request->user()->id,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('user.order.history')->with('error', 'Failed to re-book order. Please try again.');
        }

        if ($result['added'] === 0) {
            return redirect()->route('cart.index')
                ->with('error', 'None of the items from this order are currently available.');
        }

        $message = "Successfully added {$result['added']} item(s) to your cart.";

        if ($result['skipped']) {
            $message .= ' Some items were unavailable: ' . implode(', ', $result['skipped']);
        }

        return redirect()->route('cart.index')->with('success', $message);
    }
}
