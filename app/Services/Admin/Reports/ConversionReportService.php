<?php

namespace App\Services\Admin\Reports;

use App\Models\Facility;
use App\Models\Product;
use App\Models\SiteEvent;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Shows at which step visitors leave the shop or a reservation.
 */
class ConversionReportService
{
    private const FUNNELS = [
        'Shopping' => [
            'product_view' => 'Viewed a product',
            'add_to_cart' => 'Added to cart',
            'checkout_start' => 'Started checkout',
            'purchase' => 'Placed an order',
        ],
        'Facility reservation' => [
            'facility_view' => 'Viewed a facility',
            'reservation_start' => 'Filled in the booking form',
            'reservation_complete' => 'Confirmed the reservation',
        ],
    ];

    private const OTHERS = [
        'home_view' => 'Homepage visits',
        'search' => 'Searches',
        'filter' => 'Filter uses',
        'wishlist_add' => 'Wishlist additions',
        'remove_from_cart' => 'Removed from cart',
    ];

    public function build(CarbonInterface $from, CarbonInterface $to): array
    {
        $events = fn (): Builder => SiteEvent::whereBetween('created_at', [$from, $to]);
        $visits = $events()->groupBy('name')->selectRaw('name, COUNT(DISTINCT visit) as visits, COUNT(*) as total')->get()->keyBy('name');

        return [
            'visits' => $events()->distinct()->count('visit'),
            'funnels' => array_map(fn (array $steps) => $this->funnel($steps, $visits), self::FUNNELS),
            'others' => collect(self::OTHERS)->mapWithKeys(fn ($label, $name) => [$label => (int) ($visits[$name]->total ?? 0)])->all(),
            'searches' => $this->searches($events()),
            'products' => $this->topSubjects($events(), 'product_view', Product::class),
            'facilities' => $this->topSubjects($events(), 'facility_view', Facility::class),
        ];
    }

    private function funnel(array $steps, Collection $visits): array
    {
        $rows = [];
        $first = $previous = null;

        foreach ($steps as $name => $label) {
            $count = (int) ($visits[$name]->visits ?? 0);
            $first ??= $count;

            $rows[] = [
                'label' => $label,
                'visits' => $count,
                'share' => $first ? min(100, round($count / $first * 100, 1)) : 0,
                'left' => $previous ? max(0, round((1 - $count / $previous) * 100, 1)) : null,
            ];
            $previous = $count;
        }

        return $rows;
    }

    private function searches(Builder $events): Collection
    {
        return $events->where('name', 'search')->latest('id')->take(5000)->get(['details'])
            ->groupBy(fn (SiteEvent $event) => mb_strtolower($event->details['search_term'] ?? ''))
            ->forget('')
            ->map(fn (Collection $group, $term) => [
                'term' => $term,
                'total' => $group->count(),
                'found' => (int) ($group->first()->details['results'] ?? 0),
            ])
            ->sortByDesc('total')->take(10)->values();
    }

    private function topSubjects(Builder $events, string $name, string $type): Collection
    {
        $totals = $events->where('name', $name)->where('subject_type', $type)
            ->groupBy('subject_id')->selectRaw('subject_id, COUNT(DISTINCT visit) as total')
            ->orderByDesc('total')->take(10)->pluck('total', 'subject_id');
        $names = $type::whereKey($totals->keys())->pluck('name', 'id');

        return $totals->filter(fn ($total, $id) => $names->has($id))->mapWithKeys(fn ($total, $id) => [$names[$id] => (int) $total]);
    }
}
