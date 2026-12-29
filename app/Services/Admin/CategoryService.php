<?php

namespace App\Services\Admin;

use App\Models\Category;
use App\Services\Shared\FileUploadService;
use App\Services\Shared\PhotoCopyService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategoryService
{
    public function __construct(private FileUploadService $uploads, private PhotoCopyService $photos) {}

    public function paginate(?string $search): LengthAwarePaginator
    {
        return Category::whereNull('parent_id')
            ->with('children')
            ->when($search, fn (Builder $query) => $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhereHas('children', function ($childQuery) use ($search) {
                        $childQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('slug', 'like', "%{$search}%");
                    });
            }))
            ->orderBy('id', 'DESC')
            ->paginate(5)
            ->withQueryString();
    }

    public function parents(?int $exceptId = null): Collection
    {
        return Category::whereNull('parent_id')
            ->when($exceptId, fn (Builder $query) => $query->where('id', '!=', $exceptId))
            ->get();
    }

    public function save(Category $category, array $data, ?UploadedFile $image): Category
    {
        $category->name = Str::title($data['name']);
        $category->slug = Str::slug($data['name']);
        $category->parent_id = $data['parent_id'] ?? null;

        if ($image) {
            $this->uploads->deletePublicFile(PhotoCopyService::CATEGORIES, $category->image);
            $this->photos->deleteDisplayCopy(PhotoCopyService::CATEGORIES, $category->image);
            $category->image = $this->uploads->storeImage($image, [
                ['path' => public_path(PhotoCopyService::CATEGORIES), 'cover' => [300, 300, 'top']],
            ]);
            $this->photos->createDisplayCopy(PhotoCopyService::CATEGORIES, $category->image);
        }

        $category->save();

        return $category;
    }

    /**
     * Archive a category. Its children are archived by the model's "deleting" event.
     */
    public function archive(Category $category): void
    {
        DB::transaction(fn () => $category->delete());
    }

    public function restore(Category $category): void
    {
        DB::transaction(fn () => $category->restore());
    }

    public function paginateArchived(): LengthAwarePaginator
    {
        return Category::onlyTrashed()
            ->whereNull('parent_id')
            ->with('archivedChildren')
            ->orderBy('id', 'DESC')
            ->paginate(5);
    }

    /**
     * Archived categories whose parent is still active.
     */
    public function archivedChildrenOfActiveParents(): Collection
    {
        return Category::onlyTrashed()
            ->whereNotNull('parent_id')
            ->whereHas('parent', function ($query) {
                $query->withTrashed()->whereNull('deleted_at');
            })
            ->orderBy('id', 'DESC')
            ->get();
    }
}
