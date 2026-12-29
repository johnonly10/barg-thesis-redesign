<?php

namespace App\Services\Admin;

use App\Http\Requests\Admin\StoreFacilityRequest;
use App\Http\Requests\Admin\UpdateFacilityRequest;
use App\Models\Addon;
use App\Models\Facility;
use App\Models\Price;
use App\Services\Shared\FileUploadService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FacilityService
{
    private const FOLDER = 'facilities';

    private const SORTABLE_COLUMNS = ['created_at', 'name', 'facility_type', 'description', 'updated_at', 'id'];

    public function __construct(private FileUploadService $uploads) {}

    public function paginate(?string $search, $archived, ?string $sortColumn, ?string $sortDirection): LengthAwarePaginator
    {
        $column = $search ? 'name' : $sortColumn;

        return Facility::with('facilityAttributes', 'prices')
            ->where('archived', $archived)
            ->when($search, fn (Builder $query) => $query
                ->whereAny(['name', 'description', 'facility_type'], 'like', "%{$search}%"))
            ->orderBy(
                in_array($column, self::SORTABLE_COLUMNS) ? $column : 'created_at',
                strtolower($sortDirection ?? '') === 'asc' ? 'asc' : 'desc'
            )
            ->paginate(10)
            ->withQueryString();
    }

    /**
     * Add-ons that are free, or already belong to the given facility.
     */
    public function selectableAddons(?Facility $facility = null): Collection
    {
        return Addon::where('is_available', true)
            ->where(fn (Builder $query) => $query
                ->whereNull('facility_id')
                ->when($facility, fn (Builder $q) => $q->orWhere('facility_id', $facility->id)))
            ->orderBy('name')
            ->get();
    }

    public function create(StoreFacilityRequest $request): Facility
    {
        return DB::transaction(function () use ($request) {
            $facility = new Facility($this->values($request));

            if ($request->hasFile('requirements')) {
                $facility->requirements = $this->storeRequirements($request->file('requirements'));
            }

            $this->storeImages($facility, $request);
            $facility->save();

            $this->syncAttributes($facility, $request->facilityAttributes());
            $this->syncPrices($facility, $request->prices());

            if (in_array($facility->facility_type, ['whole_place', 'both'])) {
                $facility->discounts()->sync($request->selectedIds('selected_discounts'));
            }

            $this->syncAddons($facility, $request->selectedIds('selected_addons'));

            return $facility;
        });
    }

    public function update(Facility $facility, UpdateFacilityRequest $request): Facility
    {
        return DB::transaction(function () use ($facility, $request) {
            $facility->fill($this->values($request));

            if ($request->hasFile('requirements')) {
                $facility->requirements = $this->storeRequirements($request->file('requirements'));
            }

            $this->storeImages($facility, $request);
            $facility->save();

            $this->syncAttributes($facility, $request->facilityAttributes());
            $this->syncPrices($facility, $request->prices());
            $this->syncAddons($facility, $request->selectedIds('selected_addons'));

            return $facility;
        });
    }

    public function archive(Facility $facility): void
    {
        $facility->update(['archived' => 1, 'archived_at' => now()]);
    }

    public function restore($ids): void
    {
        Facility::whereIn('id', $ids)->update(['archived' => 0, 'archived_at' => null]);
    }

    public function requirementsNameIsTaken(UploadedFile $file): bool
    {
        return Facility::where('requirements', $this->requirementsPath($file))->exists();
    }

    private function values(StoreFacilityRequest $request): array
    {
        $data = $request->validated();

        return [
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'facility_type' => $data['facility_type'],
            'description' => $data['description'],
            'rules_and_regulations' => $data['rules_and_regulations'] ?? null,
            'created_by' => $request->user()->id,
        ] + Arr::only($data, ['location', 'amenities', 'operating_hours']) + ($data['facility_type'] === 'both' ? ['facility_selection_both' => $data['facility_selection_both']] : []);
    }

    private function requirementsPath(UploadedFile $file): string
    {
        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));

        return self::FOLDER . '/' . now()->timestamp . "-$name." . $file->getClientOriginalExtension();
    }

    private function storeRequirements(UploadedFile $file): string
    {
        return $file->storeAs($this->requirementsPath($file), ['disk' => 'public']);
    }

    private function storeImages(Facility $facility, StoreFacilityRequest $request): void
    {
        $timestamp = now()->timestamp;

        if ($request->hasFile('image')) {
            $facility->image = $this->storeImage($request->file('image'), "$timestamp." . $request->file('image')->extension());
        }

        if ($request->hasFile('images')) {
            $facility->images = collect($request->file('images'))
                ->values()
                ->map(fn (UploadedFile $image, int $index) => $this->storeImage($image, "$timestamp." . ($index + 1) . '.' . $image->extension()))
                ->implode(',');
        }
    }

    private function storeImage(UploadedFile $image, string $fileName): string
    {
        return self::FOLDER . '/' . $this->uploads->storeImage($image, [
            ['path' => storage_path('app/public/facilities'), 'cover' => [689, 689, 'center']],
            ['path' => storage_path('app/public/facilities/thumbnails'), 'resize' => [300, 300]],
        ], $fileName);
    }

    /**
     * Make the rooms, or the whole capacity, of the facility match the submitted ones.
     */
    private function syncAttributes(Facility $facility, array $attributes): void
    {
        if (empty($attributes)) {
            return;
        }

        $keptIds = array_map(function (array $values) use ($facility) {
            $record = $facility->facilityAttributes()->findOrNew($values['id'] ?? null);
            $isWhole = ! empty($values['whole_capacity']);

            $record->fill([
                'room_name' => $isWhole ? null : ($values['room_name'] ?? null),
                'capacity' => $isWhole ? null : ($values['capacity'] ?? null),
                'sex_restriction' => $isWhole ? null : ($values['sex_restriction'] ?? null),
                'whole_capacity' => $isWhole ? $values['whole_capacity'] : null,
            ])->save();

            return $record->id;
        }, $attributes);

        if (! $facility->wasRecentlyCreated) {
            $facility->facilityAttributes()->whereNotIn('id', $keptIds)->delete();
        }
    }

    private function syncPrices(Facility $facility, array $prices): void
    {
        $keptIds = array_map(function (array $values) use ($facility) {
            $price = $facility->prices()->findOrNew($values['id']);
            $price->fill(Arr::except($values, 'id'))->save();

            return $price->id;
        }, $prices);

        if (! $facility->wasRecentlyCreated) {
            Price::destroy($facility->prices()->whereNotIn('id', $keptIds)->pluck('id'));
        }
    }

    private function syncAddons(Facility $facility, array $addonIds): void
    {
        if (! $facility->wasRecentlyCreated) {
            $facility->addons()->update(['facility_id' => null]);
        }

        Addon::whereIn('id', $addonIds)->update(['facility_id' => $facility->id]);
    }
}
