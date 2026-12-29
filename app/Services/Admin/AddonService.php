<?php

namespace App\Services\Admin;

use App\Models\Addon;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class AddonService
{
    public function paginate(array $filters): LengthAwarePaginator
    {
        $filters = array_filter($filters, 'filled');

        $query = Addon::with('user', 'facility')
            ->when($filters['search'] ?? null, fn (Builder $query, $search) => $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('facility', fn ($facility) => $facility->where('name', 'like', "%{$search}%"));
            }))
            ->when($filters['facility'] ?? null, fn (Builder $query, $id) => $query->where('facility_id', $id))
            ->when($filters['price_type'] ?? null, fn (Builder $query, $type) => $query->where('price_type', $type))
            ->when($filters['availability'] ?? null, fn (Builder $query, $value) => $query->where('is_available', $value === 'available'))
            ->when($filters['refundable'] ?? null, fn (Builder $query, $value) => $query->where('is_refundable', $value === 'yes'))
            ->when($filters['billing_cycle'] ?? null, fn (Builder $query, $cycle) => $query->where('billing_cycle', $cycle))
            ->when($filters['quantity_based'] ?? null, fn (Builder $query, $value) => $query->where('is_based_on_quantity', $value === 'yes'));

        match ($filters['sort_by'] ?? 'newest') {
            'oldest' => $query->orderBy('created_at', 'ASC'),
            'name_asc' => $query->orderBy('name', 'ASC'),
            'name_desc' => $query->orderBy('name', 'DESC'),
            'price_low' => $query->orderBy('base_price', 'ASC'),
            'price_high' => $query->orderBy('base_price', 'DESC'),
            default => $query->orderBy('created_at', 'DESC'),
        };

        return $query->paginate(10)->withQueryString();
    }

    public function paginateArchived(?string $search): LengthAwarePaginator
    {
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], trim((string) $search)) . '%';

        return Addon::onlyTrashed()
            ->with(['user', 'facility'])
            ->when(filled($search), fn (Builder $query) => $query->where(fn ($q) => $q
                ->where('name', 'like', $like)
                ->orWhere('description', 'like', $like)))
            ->latest('deleted_at')
            ->paginate(10)
            ->withQueryString();
    }

    public function create(array $data, User $user): Addon
    {
        $data = array_merge($data, match ($data['price_type']) {
            'per_unit' => ['is_based_on_quantity' => false, 'is_refundable' => false],
            'flat_rate' => ['is_based_on_quantity' => false, 'capacity' => null, 'quantity' => null],
            'per_night' => ['is_based_on_quantity' => true, 'is_refundable' => false, 'capacity' => null],
            'per_item' => ['is_refundable' => false, 'capacity' => null],
        });

        return Addon::create($data + ['user_id' => $user->id]);
    }

    public function update(Addon $addon, array $data): Addon
    {
        $addon->update(array_merge($data, match ($data['price_type']) {
            'per_unit' => ['is_based_on_quantity' => false, 'is_refundable' => false, 'capacity' => $data['capacity'] ?? 1, 'quantity' => 1],
            'flat_rate' => ['is_based_on_quantity' => false, 'capacity' => null, 'quantity' => null],
            'per_night' => ['is_based_on_quantity' => false, 'is_refundable' => false, 'capacity' => null, 'quantity' => null],
            'per_item' => ['is_refundable' => false, 'capacity' => null, 'quantity' => $data['quantity'] ?? 1, 'billing_cycle' => 'per_contract'],
        }));

        return $addon;
    }
}
