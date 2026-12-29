<?php

namespace App\Services\User;

use App\Models\Payment;
use App\Models\User;
use App\Services\Shared\PromotionService;
use App\Services\Shared\ReservationPeriodService;

/**
 * Figures and latest records on the customer's account dashboard.
 */
class AccountDashboardService
{
    private const LATEST = 3;

    public function __construct(private ReservationPeriodService $periods, private PromotionService $promotions) {}

    public function data(User $user): array
    {
        $reservations = $user->payments()
            ->with(['availability.facility', 'transactionReservations.availability'])
            ->latest()
            ->limit(self::LATEST)
            ->get()
            ->each(fn (Payment $payment) => $this->periods->attachTo($payment));

        return [
            'activeOrders' => $user->orders()->whereNotIn('status', ['canceled', 'pickedup'])->count(),
            'pickedUpOrders' => $user->orders()->where('status', 'pickedup')->count(),
            'activeReservations' => $user->payments()->whereNotIn('status', ['completed', 'canceled'])->count(),
            'completedReservations' => $user->payments()->where('status', 'completed')->count(),
            'orders' => $user->orders()->withCount('orderItems')->latest()->limit(self::LATEST)->get(),
            'reservations' => $reservations,
            'offers' => $this->promotions->offersFor($user),
            'rewards' => $this->promotions->rewardProgress($user),
        ];
    }
}
