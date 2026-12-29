<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\TimeSlotHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CompleteOrderPaymentRequest;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\Admin\OrderService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request)
    {
        $orders = $this->orders->paginate($request->only([
            'search', 'order_status', 'time_slot_range', 'transaction_status',
            'date_type', 'date_from', 'date_to', 'sort_by',
        ]));

        if ($request->ajax()) {
            return response()->json([
                'orders' => view('admin.orders.partials.table', compact('orders'))->render(),
                'pagination' => view('admin.orders.partials.pagination', compact('orders'))->render(),
                'count' => $orders->total(),
            ]);
        }

        return view('admin.orders.index', [
            'orders' => $orders,
            'timeSlots' => TimeSlotHelper::time(),
            'totals' => $this->orders->countByStatus(),
        ]);
    }

    public function show($order_id)
    {
        $order = Order::with(['orderItems.product', 'user', 'updatedBy'])->findOrFail($order_id);

        return view('admin.orders.show', [
            'order' => $order,
            'transaction' => $this->orders->latestTransaction($order),
        ]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request)
    {
        $this->orders->updateStatus(
            Order::with('orderItems')->findOrFail($request->order_id),
            $request->order_status,
            $request->canceled_reason,
            $request->user()
        );

        return back()->with('status', 'Status updated successfully!');
    }

    public function completePayment(CompleteOrderPaymentRequest $request)
    {
        $order = $request->order();
        $transaction = $this->orders->completePayment($order, $request->amount_paid, $request->user());

        return response()->json([
            'message' => 'Payment completed successfully!',
            'order_id' => $order->id,
            'transaction_id' => $transaction->id,
        ]);
    }

    public function receipt(Order $order)
    {
        $order->load(['orderItems.product', 'orderItems.variant', 'discounts', 'user']);
        $transaction = $this->orders->latestTransaction($order);

        abort_unless($transaction, 404, 'Transaction not found for this order');

        // 80 mm wide paper, as long as the receipt needs (in points).
        $height = 360 + 27 * $order->orderItems->count() + 14 * $order->discounts->count();

        return Pdf::loadView('admin.pdf.receipt', [
            'order' => $order,
            'transaction' => $transaction,
            'orderItems' => $order->orderItems,
        ])->setPaper([0, 0, 226.77, $height])->stream('receipt_order_' . $order->id . '.pdf');
    }
}
