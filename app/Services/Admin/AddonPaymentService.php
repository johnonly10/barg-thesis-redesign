<?php

namespace App\Services\Admin;

use App\Exceptions\ActionNotAllowedException;
use App\Models\AddonPayment;

class AddonPaymentService
{
    /**
     * Record a payment or another status change of a refundable add-on.
     *
     * @return array{message: string, data: array}
     */
    public function update(AddonPayment $payment, string $status, $received): array
    {
        $this->ensureAllowed($payment, $status, $received);

        $balance = $payment->total - ($payment->downpayment_amount ?? 0);
        $change = max(0, $received - $balance);
        $totalPaid = ($payment->downpayment_amount ?? 0) + min($received, $balance);

        if ($status === 'downpayment') {
            $isFullyPaid = $totalPaid >= $payment->total;
            $payment->status = $isFullyPaid ? 'paid' : 'downpayment';
            $payment->downpayment_amount = $isFullyPaid ? $payment->total : $totalPaid;
        } else {
            $payment->status = $status;
            $payment->downpayment_amount = $status === 'paid' ? $payment->total : $payment->downpayment_amount;
        }

        // Forfeiting also cancels the reservation, see AddonPaymentObserver.
        $payment->save();

        return [
            'message' => $this->message($payment, $status, $received, $totalPaid, $change),
            'data' => [
                'status' => $payment->status,
                'downpayment_amount' => $payment->downpayment_amount ?? 0,
                'remaining_balance' => $payment->total - ($payment->downpayment_amount ?? 0),
                'change' => $change,
                'total' => $payment->total,
            ] + $this->reservationChange($payment, $status),
        ];
    }

    private function ensureAllowed(AddonPayment $payment, string $status, $received): void
    {
        $error = match (true) {
            ! $payment->canMoveTo($status) => 'Invalid status transition from ' . ucfirst($payment->status) . ' to ' . ucfirst($status),
            $status === 'downpayment' && $received <= 0 => 'Please enter a payment amount greater than 0.',
            default => null,
        };

        if ($error) {
            throw new ActionNotAllowedException(['success' => false, 'message' => $error], 422);
        }
    }

    private function message(AddonPayment $payment, string $status, $received, $totalPaid, $change): string
    {
        return match ($status) {
            'paid' => 'Payment marked as PAID successfully!',
            'forfeit' => 'Payment marked as FORFEIT. Status is now locked.',
            'refunded' => 'Payment REFUNDED successfully. Status is now locked.',
            default => 'Payment received successfully!'
                . ' Payment Received: ₱' . number_format($received, 2) . '.'
                . ' Total Paid: ₱' . number_format($totalPaid, 2) . '.'
                . ' Remaining Balance: ₱' . number_format($payment->total - $totalPaid, 2) . '.'
                . ($change > 0 ? ' Change to Return: ₱' . number_format($change, 2) . '.' : '')
                . ($payment->status === 'paid' ? ' Status automatically updated to PAID (full payment received).' : ''),
        };
    }

    private function reservationChange(AddonPayment $payment, string $status): array
    {
        if ($status !== 'forfeit') {
            return [];
        }

        $reservation = $payment->load('addonTransaction.transactionReservation.payment')
            ->addonTransaction->first()?->transactionReservation?->payment;

        return $reservation?->status === 'canceled'
            ? ['reservation_status_changed' => true, 'new_reservation_status' => 'canceled']
            : [];
    }
}
