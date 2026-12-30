<?php

namespace App\Services\Admin;

use App\Exceptions\ActionNotAllowedException;
use App\Models\AddonTransaction;
use App\Models\Facility;
use App\Models\Payment;
use App\Models\QualificationApproval;
use App\Models\User;
use App\Services\Shared\NotificationService;
use App\Services\Shared\ReservationCancellationService;
use App\Services\Shared\ReservationPeriodService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReservationManagementService
{
    public function __construct(
        private ReservationPeriodService $periods,
        private ReservationCancellationService $cancellations,
        private NotificationService $notifications,
    ) {}

    public function paginate(array $filters): LengthAwarePaginator
    {
        $filters = array_filter($filters, 'filled');

        $query = Payment::with([
            'availability.facility',
            'availability.facilityAttribute',
            'user',
            'updatedBy',
            'paymentDetails.facility',
            'transactionReservations.availability',
        ])
            ->when($filters['search'] ?? null, fn (Builder $query, $term) => $query->where(fn (Builder $q) => $q
                ->whereHas('user', fn ($user) => $user->whereAny(['name', 'email'], 'LIKE', "%{$term}%"))
                ->orWhereHas('availability.facility', fn ($facility) => $facility->where('name', 'LIKE', "%{$term}%"))
                ->orWhere('status', 'LIKE', "%{$term}%")))
            ->when($filters['status'] ?? null, fn (Builder $query, $status) => $query->where('status', $status))
            ->when($filters['date_from'] ?? null, fn (Builder $query, $date) => $query->whereRelation('availability', 'date_from', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, $date) => $query->whereRelation('availability', 'date_to', '<=', $date))
            ->when($filters['facility'] ?? null, fn (Builder $query, $id) => $query->whereRelation('availability', 'facility_id', $id));

        [$column, $direction] = match ($filters['sort_by'] ?? 'newest') {
            'oldest' => ['created_at', 'asc'],
            'price_high' => ['total_price', 'desc'],
            'price_low' => ['total_price', 'asc'],
            default => ['created_at', 'desc'],
        };

        $reservations = $query->orderBy($column, $direction)->paginate(10);
        $reservations->each(fn (Payment $reservation) => $this->periods->attachTo($reservation));

        return $reservations;
    }

    public function countByStatus(): array
    {
        $counts = Payment::groupBy('status')->selectRaw('status, count(*) as total')->pluck('total', 'status');

        return collect(array_keys(Payment::STATUS_TRANSITIONS))
            ->mapWithKeys(fn ($status) => [$status => $counts[$status] ?? 0])
            ->all();
    }

    /**
     * Facilities that have at least one reservation.
     */
    public function reservedFacilities(): Collection
    {
        return Facility::select('id', 'name')->whereHas('availabilities.payments')->orderBy('name')->get();
    }

    /**
     * Load everything the reservation details page shows.
     */
    public function details($id): Payment
    {
        $reservation = Payment::with([
            'user.college',
            'user.course',
            'availability.facility',
            'availability.facilityAttribute',
            'transactionReservations.availability',
            'transactionReservations.addonTransactions.addon',
            'transactionReservations.addonTransactions.addonReservation',
            'transactionReservations.addonTransactions.addonPayment.addon',
            'transactionReservations.addonTransactions.addonPayment.reservation',
            'priceDiscounts.price',
            'updatedBy' => fn ($query) => $query->where('utype', User::TYPE_ADMIN),
        ])->findOrFail($id);

        if (! $reservation->availability) {
            return $reservation;
        }

        $this->periods->attachTo($reservation);
        $reservation->grouped_availabilities = $reservation->grouped_availabilities->values();

        $reservation->qualification_approvals = QualificationApproval::whereIn('availability_id', $reservation->grouped_availabilities->pluck('id'))
            ->with('user')
            ->get();

        [$refundable, $nonRefundable] = $reservation->transactionReservations
            ->flatMap->addonTransactions
            ->filter(fn (AddonTransaction $transaction) => $transaction->addon && $transaction->addonReservation)
            ->partition(fn (AddonTransaction $transaction) => $transaction->addon->is_refundable == 1);

        $reservation->refundable_addon_transactions = $refundable->values();
        $reservation->non_refundable_addon_transactions = $nonRefundable->values();
        $reservation->refundable_addon_payments = $refundable->pluck('addonPayment')->filter()->unique('id')->values();
        $reservation->price_discounts = $reservation->priceDiscounts;
        $reservation->grouped_addons = $this->groupAddons($refundable->concat($nonRefundable));

        return $reservation;
    }

    /**
     * Move a reservation to another status. Canceling releases its capacity and add-ons.
     */
    public function updateStatus(Payment $reservation, string $status, ?string $reason, User $admin): void
    {
        $this->ensureQualificationAllows($reservation, $status);

        $changed = $status === 'canceled'
            ? $this->cancellations->cancel($reservation, [
                'canceled_at' => now(),
                'cancellation_reason' => $reason ?? 'Manually canceled by admin',
                'updated_by' => $admin->id,
            ])
            : $this->moveTo($reservation, $status, $admin);

        if (! $changed) {
            throw new ActionNotAllowedException(['error' => 'Somebody else has just changed this reservation. Please reload the page.'], 409);
        }

        if ($status === 'canceled') {
            $this->notifications->sendCanceledReservation($reservation->user, $reservation, false);
        }
    }

    private function moveTo(Payment $reservation, string $status, User $admin): bool
    {
        return DB::transaction(function () use ($reservation, $status, $admin) {
            if (! in_array($status, Payment::lockForUpdate()->findOrFail($reservation->id)->nextStatuses(), true)) {
                return false;
            }

            $reservation->update(['status' => $status, 'updated_by' => $admin->id]);
            $reservation->transactionReservations->each->update(['status' => $status]);

            return true;
        });
    }

    /**
     * Approve or reject the qualification of the customer.
     *
     * @return array the statuses the reservation can move to afterwards
     */
    public function updateQualification(QualificationApproval $qualification, string $status): array
    {
        if ($status === 'canceled') {
            $this->notifications->sendCanceledQualification($qualification->user, $qualification);
        }

        $qualification->update(['status' => $status]);

        $reservation = $qualification->availability?->payments()->first();
        $reservationStatus = $reservation->status ?? 'pending';
        $isApproved = $status === 'approved';

        return [
            'current_reservation_status' => $reservationStatus,
            'available_reservation_statuses' => match (true) {
                $isApproved => Payment::STATUS_TRANSITIONS[$reservationStatus] ?? [],
                $reservationStatus !== 'canceled' => ['canceled'],
                default => [],
            },
            'can_update_reservation' => $isApproved || $reservationStatus !== 'canceled',
        ];
    }

    private function ensureQualificationAllows(Payment $reservation, string $status): void
    {
        $qualification = $reservation->load('transactionReservations.availability.qualificationApprovals')
            ->transactionReservations
            ->pluck('availability.qualificationApprovals')
            ->flatten()
            ->filter()
            ->first();

        if ($qualification?->status === 'pending') {
            throw new ActionNotAllowedException([
                'error' => 'Cannot update reservation status. User qualification is still pending approval.',
            ], 403);
        }

        if ($qualification?->status === 'canceled' && $status !== 'canceled') {
            throw new ActionNotAllowedException([
                'error' => 'Cannot update reservation status. User qualification was rejected. Only cancellation is allowed.',
            ], 403);
        }
    }

    /**
     * One line per add-on, with its dates and quantities added up.
     */
    private function groupAddons(Collection $transactions): Collection
    {
        return $transactions
            ->groupBy(fn (AddonTransaction $transaction) => $transaction->addon->id)
            ->map(function (Collection $group) {
                $addon = $group->first()->addon;
                $reservations = $group->pluck('addonReservation');
                $dateFrom = $reservations->min('date_from');
                $dateTo = $reservations->max('date_to');

                $days = $addon->billing_cycle === 'per_day'
                    ? $reservations->pluck('date_from')->filter()->unique()->count()
                    : (int) $reservations->sum('days');

                return (object) [
                    'addon_name' => $addon->name,
                    'base_price' => $addon->base_price ?? 0,
                    'billing_cycle' => $addon->billing_cycle ?? '—',
                    'billing_cycle_label' => ucfirst(str_replace('_', ' ', $addon->billing_cycle ?? '—')),
                    'is_contract' => $addon->billing_cycle === 'per_contract',
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'date_from_fmt' => $dateFrom ? Carbon::parse($dateFrom)->format('M d, Y') : '—',
                    'date_to_fmt' => $dateTo ? Carbon::parse($dateTo)->format('M d, Y') : '—',
                    'quantity' => (int) $reservations->sum('quantity') ?: null,
                    'days' => $days ?: null,
                ];
            })
            ->values();
    }
}
