<?php

namespace App\Services\Admin\Reports\Center;

use App\Models\Payment;
use App\Services\Admin\FacilityUsageService;
use App\Support\Reports\ReportDocument;
use App\Support\Reports\ReportFormat as Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Facility and reservation reports of the report center.
 */
class FacilityReports
{
    private const REVENUE_NOTE = 'Only completed reservations count as revenue. They are counted on the day they were booked.';

    public function __construct(private FacilityUsageService $usage) {}

    public function reservations(ReportFilters $filters): ReportDocument
    {
        $payments = $this->usage->reservations($filters->range, $filters->facility?->id, $filters->status);
        $completed = $payments->where('status', 'completed');
        $top = $payments->groupBy(fn (Payment $payment) => $payment->availability->facility->name ?? 'Deleted facility')->sortByDesc->count();

        return $this->document('Reservation Report', 'RSV')
            ->stat('Reservations', $payments->count())
            ->stat('Pending', $payments->where('status', 'pending')->count())
            ->stat('Reserved', $payments->where('status', 'reserved')->count())
            ->stat('Completed', $completed->count())
            ->stat('Cancelled', $payments->where('status', 'canceled')->count())
            ->stat('Revenue', $completed->sum('total_price'), 'money')
            ->finding($top->isNotEmpty() ? "{$top->keys()->first()} was booked most: " . Format::count($top->first()->count(), 'reservation') . '.' : 'There is no reservation in this period.')
            ->table('Reservations', $this->columns(['price' => ['Amount', 'money', 14]]), $payments->map($this->row(...)))
            ->note('Shows every reservation with at least one day inside the period. The amount is only revenue once the reservation is completed.');
    }

    public function history(ReportFilters $filters): ReportDocument
    {
        $payments = $this->booked($filters)->when($filters->status, fn (Collection $rows, $status) => $rows->where('status', $status));
        $handled = $payments->whereNotNull('updated_by');

        return $this->document('Reservation History Report', 'RSH')
            ->stat('Reservations made', $payments->count())
            ->stat('Handled by an admin', $handled->count())
            ->stat('Still pending', $payments->where('status', 'pending')->count())
            ->stat('Cancelled', $payments->where('status', 'canceled')->count())
            ->finding($payments->isEmpty() ? 'No reservation was made in this period.' : Format::value($handled->count() / $payments->count() * 100, 'percent') . ' of the reservations were handled by an admin.')
            ->table('Reservations by booking date', [
                'id' => ['No.', 'text', 6],
                'booked' => ['Booked', 'datetime', 14],
                'customer' => ['Customer', 'text', 17],
                'facility' => ['Facility', 'text', 16],
                'dates' => ['Stay', 'text', 14],
                'status' => ['Status', 'status', 9],
                'updated' => ['Last change', 'datetime', 14],
                'by' => ['Changed by', 'text', 10],
            ], $payments->map(fn (Payment $payment) => $this->row($payment) + [
                'updated' => $payment->updated_at->gt($payment->created_at) ? $payment->updated_at : null,
                'by' => $payment->updatedBy?->name,
            ]))
            ->note('The period is the day on which the reservation was made.');
    }

    public function utilization(ReportFilters $filters): ReportDocument
    {
        $rows = $this->usage->utilization($filters->range, $filters->facility?->id);
        $busiest = $rows->first();
        $idle = $rows->where('days', 0);

        return $this->document('Facility Utilization Report', 'UTL', false)
            ->stat('Facilities', $rows->count())
            ->stat('Days in the period', $filters->range->days())
            ->stat('Average utilization', $rows->avg('rate') ?? 0, 'percent')
            ->finding($busiest && $busiest['days'] ? "{$busiest['facility']} was used most: " . Format::count($busiest['days'], 'day') . ' (' . Format::value($busiest['rate'], 'percent') . ').' : null)
            ->finding($idle->isNotEmpty() ? 'Not used in this period: ' . $idle->pluck('facility')->join(', ', ' and ') . '.' : null)
            ->chart('ranking', $rows->pluck('facility')->all(), ['Utilization' => $rows->pluck('rate')->map(fn ($rate) => round($rate, 1))], 'percent')
            ->table('Utilization per facility', [
                'facility' => ['Facility', 'text', 30],
                'type' => ['Type', 'text', 18],
                'reservations' => ['Reservations', 'number', 17],
                'days' => ['Days in use', 'number', 17],
                'rate' => ['Utilization', 'percent', 18],
            ], $rows)
            ->note('A day counts as used when at least one reserved or completed reservation covers it. Pending and cancelled reservations do not count.');
    }

    public function revenue(ReportFilters $filters): ReportDocument
    {
        $payments = $this->booked($filters)->where('status', 'completed');
        $total = $payments->sum('total_price');
        $facilities = $this->perFacility($payments, $total);

        return $this->document('Facility Revenue Report', 'FRV')
            ->stat('Completed reservations', $payments->count())
            ->stat('Total revenue', $total, 'money')
            ->stat('Average per reservation', $payments->avg('total_price') ?? 0, 'money')
            ->finding($facilities->isEmpty() ? 'No reservation of this period is completed.' : "{$facilities[0]['facility']} earned the most: " . Format::value($facilities[0]['revenue'], 'money') . ' (' . Format::value($facilities[0]['share'], 'percent') . ').')
            ->chart('ranking', $facilities->pluck('facility')->all(), ['Revenue' => $facilities->pluck('revenue')], 'money')
            ->table('Revenue per facility', [
                'facility' => ['Facility', 'text', 40],
                'reservations' => ['Reservations', 'number', 18],
                'share' => ['Share', 'percent', 16],
                'revenue' => ['Revenue', 'money', 26],
            ], $facilities, ['reservations' => $payments->count(), 'revenue' => $total])
            ->table('Completed reservations', $this->columns(['price' => ['Amount', 'money', 14]]), $payments->map($this->row(...)), ['price' => $total])
            ->note(self::REVENUE_NOTE);
    }

    public function mostReserved(ReportFilters $filters): ReportDocument
    {
        $payments = $this->usage->reservations($filters->range)->where('status', '!=', 'canceled');
        $rows = $this->perFacility($payments, 0)->sortByDesc('reservations')->values()
            ->map(fn (array $row, int $index) => ['rank' => $index + 1, 'share' => $row['reservations'] / $payments->count() * 100] + $row);

        return $this->document('Most Reserved Facilities Report', 'MRF', false)
            ->stat('Reservations', $payments->count())
            ->stat('Facilities reserved', $rows->count())
            ->finding($rows->isEmpty() ? 'There is no reservation in this period.' : "{$rows[0]['facility']} received " . Format::value($rows[0]['share'], 'percent') . ' of all reservations.')
            ->chart('ranking', $rows->pluck('facility')->all(), ['Reservations' => $rows->pluck('reservations')])
            ->table('Ranking', [
                'rank' => ['Rank', 'number', 10],
                'facility' => ['Facility', 'text', 40],
                'guests' => ['Customers', 'number', 16],
                'reservations' => ['Reservations', 'number', 18],
                'share' => ['Share', 'percent', 16],
            ], $rows, ['reservations' => $payments->count()])
            ->note('Cancelled reservations are left out.');
    }

    public function pending(ReportFilters $filters): ReportDocument
    {
        $payments = $this->usage->reservations(null, $filters->facility?->id, 'pending')->sortBy('created_at');
        $today = today()->toDateString();
        $late = $payments->filter(fn (Payment $payment) => $payment->date_to && $payment->date_to < $today);

        return $this->document('Pending Reservations Report', 'PND')
            ->stat('Pending reservations', $payments->count())
            ->stat('Stay already over', $late->count())
            ->stat('Amount if completed', $payments->sum('total_price'), 'money')
            ->finding($payments->isEmpty() ? 'No reservation waits for a decision.' : 'The oldest request was made ' . $payments->first()->created_at->diffForHumans() . '.')
            ->finding($late->isNotEmpty() ? Format::count($late->count(), 'pending reservation') . ' had a stay that is already over and should be completed or cancelled.' : null)
            ->table('Waiting for a decision', $this->columns(['booked' => ['Requested', 'datetime', 14], 'price' => ['Amount', 'money', 14]]), $payments->map($this->row(...)), [], 'No reservation is pending.')
            ->note('Pending amounts are not revenue.');
    }

    public function cancelled(ReportFilters $filters): ReportDocument
    {
        $all = $this->booked($filters);
        $payments = $all->where('status', 'canceled');
        $reasons = $payments->countBy(fn (Payment $payment) => $payment->cancellation_reason ?: 'No reason given')->sortDesc();

        return $this->document('Cancelled Reservations Report', 'CXL')
            ->stat('Cancelled', $payments->count())
            ->stat('Reservations made', $all->count())
            ->stat('Cancellation rate', $all->count() ? $payments->count() / $all->count() * 100 : 0, 'percent')
            ->stat('Amount not earned', $payments->sum('total_price'), 'money')
            ->finding($reasons->isEmpty() ? 'No reservation of this period was cancelled.' : 'Most common reason: ' . rtrim($reasons->keys()->first(), '.') . ' (' . $reasons->first() . ').')
            ->table('Cancelled reservations', [
                'id' => ['No.', 'text', 6],
                'customer' => ['Customer', 'text', 17],
                'facility' => ['Facility', 'text', 16],
                'dates' => ['Stay', 'text', 14],
                'cancelled' => ['Cancelled', 'datetime', 14],
                'reason' => ['Reason', 'text', 20],
                'price' => ['Amount', 'money', 13],
            ], $payments->map(fn (Payment $payment) => $this->row($payment) + [
                'cancelled' => $payment->canceled_at,
                'reason' => $payment->cancellation_reason,
            ]))
            ->note('The period is the day on which the reservation was made.');
    }

    public function availability(ReportFilters $filters): ReportDocument
    {
        $rows = $this->usage->availability($filters->range, $filters->facility?->id);
        $maintenance = $rows->where('status', 'maintenance');

        return $this->document('Facility Availability Report', 'AVL', false)
            ->stat('Facilities', $rows->count())
            ->stat('Open for booking', $rows->where('status', 'available')->count())
            ->stat('Under maintenance', $maintenance->count())
            ->stat('Full days', $rows->sum('full'))
            ->finding($maintenance->isNotEmpty() ? 'Under maintenance: ' . $maintenance->pluck('facility')->join(', ', ' and ') . '.' : null)
            ->finding(($free = $rows->sortByDesc('free')->first()) ? "{$free['facility']} has the most free days: {$free['free']} of {$filters->range->days()}." : null)
            ->table('Days per facility', [
                'facility' => ['Facility', 'text', 28],
                'status' => ['Status', 'status', 18],
                'capacity' => ['Capacity', 'number', 12],
                'free' => ['Free days', 'number', 14],
                'partly' => ['Partly booked', 'number', 14],
                'full' => ['Full days', 'number', 14],
            ], $rows)
            ->note('A place that is booked as a whole is full on that day. Pending reservations hold their place as well.');
    }

    private function document(string $title, string $code, bool $landscape = true): ReportDocument
    {
        return new ReportDocument($title, $code, 'facility', 'sales', $landscape);
    }

    /** Reservations that were made in the period. */
    private function booked(ReportFilters $filters): Collection
    {
        return $this->usage->query()
            ->whereBetween('created_at', $filters->range->bounds())
            ->when($filters->facility, fn (Builder $query, $facility) => $query->whereRelation('availability', 'facility_id', $facility->id))
            ->latest()->get()
            ->each($this->usage->attachStay(...));
    }

    private function perFacility(Collection $payments, float $total): Collection
    {
        return $payments->groupBy(fn (Payment $payment) => $payment->availability->facility->name ?? 'Deleted facility')
            ->map(fn (Collection $rows, string $name) => [
                'facility' => $name,
                'reservations' => $rows->count(),
                'guests' => $rows->unique('user_id')->count(),
                'revenue' => (float) $rows->sum('total_price'),
                'share' => $total ? $rows->sum('total_price') / $total * 100 : 0,
            ])
            ->toBase()->sortByDesc('revenue')->values();
    }

    private function columns(array $last): array
    {
        return [
            'id' => ['No.', 'text', 7],
            'customer' => ['Customer', 'text', 21],
            'facility' => ['Facility', 'text', 19],
            'room' => ['Room', 'text', 13],
            'dates' => ['Stay', 'text', 16],
            'status' => ['Status', 'status', 10],
        ] + $last;
    }

    private function row(Payment $payment): array
    {
        return [
            'id' => "#{$payment->id}",
            'booked' => $payment->created_at,
            'customer' => $payment->user->name ?? null,
            'facility' => $payment->availability->facility->name ?? null,
            'room' => $payment->availability?->facilityAttribute?->room_name,
            'dates' => $payment->stay,
            'status' => $payment->status,
            'price' => (float) $payment->total_price,
        ];
    }
}
