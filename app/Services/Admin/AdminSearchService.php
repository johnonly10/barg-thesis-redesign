<?php

namespace App\Services\Admin;

use App\Models\Facility;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Support\Reports\ReportFormat;
use Illuminate\Support\Collection;

/**
 * Search box in the top bar of the admin panel.
 */
class AdminSearchService
{
    private const LIMIT = 5;

    /**
     * @return array<string, array<int, array{label: string, text: ?string, url: string}>> results per group
     */
    public function find(string $term, User $user): array
    {
        $groups = ['Pages' => $this->pages($term, $user)];

        // A director only works with the overview and the reports.
        if ($user->isAdmin()) {
            $number = ltrim($term, '#');
            $byNumber = fn ($query) => ctype_digit($number) ? $query->orWhere('id', $number) : $query;
            $byCustomer = fn ($query) => $query->whereHas('user', fn ($customer) => $customer->whereAny(['name', 'email'], 'like', "%{$term}%"));

            $groups += [
                'Products' => Product::whereAny(['name', 'sku'], 'like', "%{$term}%")->where('archived', 0)->orderBy('name')->take(self::LIMIT)->get()
                    ->map(fn (Product $product) => $this->result($product->name, number_format($product->availableStock()) . ' in stock', route('admin.products.show', $product->id))),
                'Facilities' => Facility::where('name', 'like', "%{$term}%")->where('archived', 0)->orderBy('name')->take(self::LIMIT)->get()
                    ->map(fn (Facility $facility) => $this->result($facility->name, $facility->isUnderMaintenance() ? 'Under maintenance' : 'Available', route('admin.facilities.show', $facility->id))),
                'Orders' => Order::with('user')->where(fn ($query) => $byNumber($byCustomer($query)))->latest()->take(self::LIMIT)->get()
                    ->map(fn (Order $order) => $this->result("Order #{$order->id}", ($order->user->name ?? '') . ', ' . ReportFormat::status($order->status), route('admin.order.details', ['order_id' => $order->id]))),
                'Reservations' => Payment::with(['user', 'availability.facility'])->where(fn ($query) => $byNumber($byCustomer($query)))->latest()->take(self::LIMIT)->get()
                    ->map(fn (Payment $payment) => $this->result("Reservation #{$payment->id}", ($payment->user->name ?? '') . ', ' . ($payment->availability->facility->name ?? ''), route('admin.facilities.reservations.show', $payment->id))),
                'Users' => User::whereAny(['name', 'email'], 'like', "%{$term}%")->orderBy('name')->take(self::LIMIT)->get()
                    ->map(fn (User $found) => $this->result($found->name, $found->email, route('admin.users.edit', $found->id))),
            ];
        }

        return array_filter(array_map(fn (Collection $results) => $results->values()->all(), $groups));
    }

    /** Pages of the sidebar and reports of the report center. */
    private function pages(string $term, User $user): Collection
    {
        $pages = collect(config('navigation'))
            ->filter(fn (array $section) => in_array($user->utype, $section['roles'], true))
            ->flatMap(fn (array $section) => collect($section['items'])->flatMap(fn (array $item) => isset($item['children'])
                ? array_map(fn (array $child) => $this->result($child['label'], $item['label'], route($child['route'])), $item['children'])
                : [$this->result($item['label'], $section['heading'], route($item['route']))])->all());
        $reports = collect(config('reports'))->collapse()
            ->map(fn (array $report, string $key) => $this->result("{$report['title']} report", 'Report center', route('admin.report-center.show', $key)))->values();

        return $pages->concat($reports)->filter(fn (array $page) => str_contains(strtolower($page['label']), strtolower($term)))->take(self::LIMIT);
    }

    private function result(string $label, ?string $text, string $url): array
    {
        return compact('label', 'text', 'url');
    }
}
