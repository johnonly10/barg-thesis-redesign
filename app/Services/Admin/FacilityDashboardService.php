<?php

namespace App\Services\Admin;

use App\Models\Facility;
use App\Models\Payment;
use App\Services\Shared\ReservationPeriodService;
use Illuminate\Support\Collection;

class FacilityDashboardService
{
    public function __construct(private ReservationPeriodService $periods) {}

    public function data(): array
    {
        $statuses = Payment::groupBy('status')->selectRaw('status, count(*) as total')->pluck('total', 'status');

        return [
            'dashboardData' => [
                'total_reservations' => $statuses->sum(),
                'completed_reservations' => $statuses['completed'] ?? 0,
                'pending_reservations' => $statuses['pending'] ?? 0,
                'canceled_reservations' => $statuses['canceled'] ?? 0,
                'active_facilities' => Facility::where('archived', 0)->count(),
                'total_revenue' => Payment::where('status', 'completed')->sum('total_price'),
            ],
            'reservations' => $this->recentReservations(),
            'gender' => $this->breakdown('users.sex', fn ($sex) => ucfirst($sex)),
            'department' => $this->breakdown('colleges.code', join: ['colleges', 'users.college_id', 'colleges.id']),
            'college' => $this->breakdown('courses.name', join: ['courses', 'users.course_id', 'courses.id']),
            'role' => $this->breakdown('users.role', fn ($role) => $role === 'non-employee' ? 'Guest' : ucfirst($role)),
        ];
    }

    private function recentReservations(): Collection
    {
        return Payment::with([
            'user',
            'availability.facility',
            'availability.facilityAttribute',
            'transactionReservations.availability',
        ])
            ->latest()
            ->take(10)
            ->get()
            ->each(fn (Payment $payment) => $this->periods->attachTo($payment));
    }

    /**
     * Number of reservations per value of a user column, as chart series and labels.
     */
    private function breakdown(string $column, ?callable $label = null, ?array $join = null): array
    {
        $rows = Payment::selectRaw("$column as label, COUNT(DISTINCT payments.id) as count")
            ->join('users', 'payments.user_id', '=', 'users.id')
            ->when($join, fn ($query) => $query->join($join[0], $join[1], '=', $join[2]))
            ->whereNotNull($join[1] ?? $column)
            ->groupBy($join ? [$column, $join[2]] : [$column])
            ->get();

        return [
            'series' => $rows->pluck('count')->toArray(),
            'labels' => $rows->pluck('label')->map($label ?? fn ($value) => $value)->toArray(),
        ];
    }
}
