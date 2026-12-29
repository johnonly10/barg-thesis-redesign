<?php

namespace App\Services\Admin;

use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Services\Concerns\PaginatesCollections;
use App\Services\Shared\FileUploadService;
use App\Services\Shared\NotificationService;
use App\Services\Shared\PhotoCopyService;
use App\Services\Shared\StockService;
use App\Support\Reports\ReportDocument;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductService
{
    use PaginatesCollections;

    private const MAX_GALLERY_IMAGES = 5;

    /** Orders the database can apply; the others are applied after loading. */
    private const SORTS = [
        'newest' => ['created_at', 'desc'],
        'oldest' => ['created_at', 'asc'],
        'name_asc' => ['name', 'asc'],
        'name_desc' => ['name', 'desc'],
        'sku' => ['sku', 'asc'],
        'sku_desc' => ['sku', 'desc'],
        'updated' => ['updated_at', 'desc'],
        'updated_old' => ['updated_at', 'asc'],
    ];

    public function __construct(
        private FileUploadService $uploads,
        private StockService $stock,
        private NotificationService $notifications,
        private PhotoCopyService $photos,
    ) {}

    public function paginate(array $filters, $archived = 0): LengthAwarePaginator
    {
        return $this->paginateCollection($this->filtered($filters, $archived), 10);
    }

    private function filtered(array $filters, $archived = 0, array $ids = []): Collection
    {
        $search = $filters['search'] ?? null;
        $sortBy = $filters['sort_by'] ?? 'newest';

        $products = Product::with(['category.parent', 'attributes', 'attributeValues.productAttribute'])
            ->where('archived', $archived)
            ->when($ids, fn (Builder $query) => $query->whereIn('id', $ids))
            ->when($search, fn (Builder $query) => $query->where(function ($q) use ($search) {
                $q->whereAny(['name', 'description', 'sku'], 'like', "%{$search}%");

                if (is_numeric($search)) {
                    $q->orWhere('quantity', 'like', "%{$search}%")
                        ->orWhere('price', 'like', "%{$search}%");
                }
            }))
            ->when($filters['category'] ?? null, fn (Builder $query, $category) => $query
                ->whereIn('category_id', $this->withChildCategories($category)))
            ->when(in_array($filters['featured'] ?? null, ['0', '1'], true), fn (Builder $query) => $query->where('featured', $filters['featured']))
            ->when(isset(self::SORTS[$sortBy]), fn (Builder $query) => $query->orderBy(...self::SORTS[$sortBy]))
            ->get();

        if ($stockStatus = $filters['stock_status'] ?? null) {
            $products = $products->filter(fn (Product $product) => $this->stock->levelOf($product) === $stockStatus);
        }

        // Price and stock can be on the variants, so they are compared after loading.
        $price = fn (Product $product) => (float) ($product->attributeValues->min('price') ?? $product->price);

        if (is_numeric($filters['price_min'] ?? null)) {
            $products = $products->filter(fn (Product $product) => $price($product) >= (float) $filters['price_min']);
        }

        if (is_numeric($filters['price_max'] ?? null)) {
            $products = $products->filter(fn (Product $product) => $price($product) <= (float) $filters['price_max']);
        }

        return match ($sortBy) {
            'stock_low' => $products->sortBy(fn (Product $product) => $product->current_stock),
            'stock_high' => $products->sortByDesc(fn (Product $product) => $product->current_stock),
            'price_low' => $products->sortBy($price),
            'price_high' => $products->sortByDesc($price),
            'category' => $products->sortBy(fn (Product $product) => $product->category->name ?? ''),
            'category_desc' => $products->sortByDesc(fn (Product $product) => $product->category->name ?? ''),
            default => $products,
        };
    }

    public function exportDocument(array $filters, array $ids): ReportDocument
    {
        $products = $this->filtered($filters, 0, array_filter($ids, 'is_numeric'));

        return (new ReportDocument('Products', 'PRD'))
            ->period('As of ' . now('Asia/Manila')->format('F j, Y'))
            ->table(null, [
                'name' => ['Name'],
                'sku' => ['SKU'],
                'category' => ['Category'],
                'variant' => ['Variant'],
                'price' => ['Price', 'money'],
                'stock' => ['Stock', 'number'],
                'status' => ['Status', 'status'],
                'created' => ['Created', 'datetime'],
                'updated' => ['Updated', 'datetime'],
            ], $products->flatMap(function (Product $product) {
                $row = fn (?string $variant, $price, $stock) => [
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'category' => $product->category?->name,
                    'variant' => $variant,
                    'price' => $price,
                    'stock' => (int) $stock,
                    'status' => $this->stock->statusFor($product, $stock),
                    'created' => $product->created_at,
                    'updated' => $product->updated_at,
                ];

                return $product->attributeValues->isNotEmpty()
                    ? $product->attributeValues->map(fn ($variant) => $row($variant->value, $variant->price, $variant->quantity))->all()
                    : [$row(null, $product->price, $product->quantity)];
            })->toBase());
    }

    /** @return int number of products that were changed */
    public function bulk(array $ids, string $action): int
    {
        return DB::transaction(fn () => Product::whereIn('id', $ids)->where('archived', 0)->get()->each(fn (Product $product) => match ($action) {
            'archive' => $this->archive($product),
            'feature' => $product->update(['featured' => 1]),
            'unfeature' => $product->update(['featured' => 0]),
        })->count());
    }

    public function find($id): Product
    {
        return Product::with('attributeValues')->findOrFail($id);
    }

    public function create(StoreProductRequest $request): Product
    {
        return DB::transaction(function () use ($request) {
            $hasVariants = $request->hasVariants();

            $product = new Product();
            $product->name = $request->name;
            $product->sku = $request->sku;
            $product->slug = Str::slug($request->name);
            $product->short_description = $request->short_description;
            $product->description = $request->description;
            $product->price = $hasVariants ? null : $request->price;
            $product->quantity = $hasVariants ? null : $request->quantity;
            $product->stock_status = $hasVariants ? 'instock' : 'outofstock';
            $product->featured = $request->featured;
            $product->category_id = $request->category_id;
            $product->reorder_quantity = $request->reorder_quantity;
            $product->outofstock_quantity = 0;
            $product->image = $this->storeImage($request->file('image'), now()->timestamp . '.' . $request->file('image')->extension());

            if ($gallery = $this->storeNewGallery($request->file('images', []))) {
                $product->images = implode(',', $gallery);
            }

            $product->save();

            $quantity = $product->quantity;
            if ($hasVariants && is_array($request->variant_name)) {
                $quantity = $this->saveVariants($product, $request)->sum('quantity');
            }

            $product->stock_status = $this->stock->statusFor($product, $quantity);
            $product->save();

            return $product;
        });
    }

    public function update(Product $product, UpdateProductRequest $request): Product
    {
        return DB::transaction(function () use ($product, $request) {
            $previousStockStatus = $product->stock_status;
            $product->fill($request->productAttributes());

            if ($request->hasFile('image')) {
                $this->deleteImage($product->image);
                $product->image = $this->storeImage($request->file('image'), now()->timestamp . '.' . $request->file('image')->extension());
            }

            $gallery = $this->updateGallery($product, $request);
            $product->images = $gallery ? implode(',', $gallery) : null;
            $product->save();

            $this->archiveVariants($request->input('removed_variant_ids', []));

            if ($request->hasVariants()) {
                $this->saveVariants($product, $request);
                $quantity = $product->attributeValues()->sum('quantity');
            } else {
                $product->attributeValues()->get()->each->delete();
                $quantity = $product->quantity;
            }

            $product->stock_status = $this->stock->statusFor($product, $quantity);
            $product->save();

            $this->archiveVariants($request->input('archived_variant_ids', []));

            if ($product->stock_status === 'instock' && $previousStockStatus !== 'instock') {
                $this->notifications->sendStockUpdate(
                    $product,
                    "Good news! The product {$product->name} is now back in stock."
                );
            }

            return $product;
        });
    }

    public function archive(Product $product): void
    {
        $product->archived = 1;
        $product->archived_at = Carbon::now();
        $product->save();
    }

    public function restore($ids): void
    {
        Product::whereIn('id', $ids)->update(['archived' => 0]);
    }

    public function paginateArchived(): LengthAwarePaginator
    {
        $products = Product::archived()->paginate(10);

        $products->each(function (Product $product) {
            if ($product->archived_at) {
                $product->archived_at = Carbon::parse($product->archived_at);
            }
        });

        return $products;
    }

    /**
     * Products at or below their reorder level, the most urgent first.
     */
    public function paginateLowStock($page): LengthAwarePaginator
    {
        $items = Product::with(['category', 'attributeValues'])->get()->flatMap(
            fn (Product $product) => $product->attributeValues->isNotEmpty()
                ? $product->attributeValues->map(fn ($variant) => $this->lowStockRow($product, $variant->quantity, $variant))
                : [$this->lowStockRow($product, $product->quantity ?? 0)]
        )->filter()->sortBy([
            ['priority', 'asc'],
            ['current_stock', 'asc'],
            ['product.name', 'asc'],
        ]);

        return $this->paginateCollection($items, 10, $page);
    }

    /**
     * Matches products by name or category for the quick search box.
     */
    public function search(?string $term): Collection
    {
        return Product::with(['category.parent', 'attributeValues.productAttribute'])
            ->where('name', 'LIKE', "%{$term}%")
            ->orWhereHas('category', fn ($query) => $query->where('name', 'LIKE', "%{$term}%"))
            ->get()
            ->each(function (Product $product) {
                $variants = $product->attributeValues;
                $total = $variants->isNotEmpty() ? $variants->sum('quantity') : $product->quantity;

                $product->total_quantity = $total;
                $product->variant_prices = $variants->isNotEmpty()
                    ? $variants->map(fn ($variant) => ['value' => $variant->value, 'price' => $variant->price])->all()
                    : [['value' => 'Base Price', 'price' => $product->price]];

                [$product->stock_status, $product->badge_class] = match (true) {
                    $total == 0, $total <= $product->outofstock_quantity => ['Out of Stock', 'badge-danger'],
                    $total <= $product->reorder_quantity => ['Reorder Level', 'badge-warning'],
                    default => ['In Stock', 'badge-success'],
                };

                $product->price = $variants->first()->price ?? $product->price;
            });
    }

    private function lowStockRow(Product $product, $quantity, ?ProductAttributeValue $variant = null): ?array
    {
        if ($quantity != 0 && $quantity > $product->reorder_quantity) {
            return null;
        }

        [$priority, $status] = match (true) {
            $quantity == 0 => [1, 'outofstock'],
            $quantity <= $product->outofstock_quantity => [1, 'lowstock'],
            default => [2, 'reorder'],
        };

        return [
            'product' => $product,
            'variant' => $variant,
            'current_stock' => $quantity,
            'is_variant' => $variant !== null,
            'priority' => $priority,
            'status' => $status,
        ];
    }

    private function withChildCategories($categoryId): array
    {
        $category = Category::with('children')->find($categoryId);

        return [$categoryId, ...($category?->children->pluck('id') ?? [])];
    }

    private function saveVariants(Product $product, StoreProductRequest $request): Collection
    {
        $existingIds = $request->input('existing_variant_ids', []);

        return collect($request->variant_name)->map(function ($name, $index) use ($product, $request, $existingIds) {
            $variant = [
                'product_id' => $product->id,
                'product_attribute_id' => $request->product_attribute_id[$index],
                'value' => $name,
                'description' => $request->variant_description[$index] ?? null,
                'price' => $request->variant_price[$index] ?? null,
                'quantity' => $request->variant_quantity[$index] ?? 0,
            ];

            if (! empty($existingIds[$index])) {
                ProductAttributeValue::find($existingIds[$index])?->update($variant);
            } else {
                ProductAttributeValue::create($variant);
            }

            return $variant;
        });
    }

    private function archiveVariants($ids): void
    {
        if (! empty($ids)) {
            ProductAttributeValue::whereIn('id', $ids)->get()->each->delete();
        }
    }

    private function storeNewGallery(array $files): array
    {
        $names = [];

        foreach ($files as $file) {
            $extension = $file->getClientOriginalExtension();

            if (in_array($extension, ['jpg', 'png', 'jpeg'])) {
                $names[] = $this->storeImage($file, now()->timestamp . '.' . (count($names) + 1) . '.' . $extension);
            }
        }

        return $names;
    }

    /**
     * Remove the images the admin discarded and append the new ones, up to the gallery limit.
     */
    private function updateGallery(Product $product, UpdateProductRequest $request): array
    {
        $gallery = ! empty($product->images) ? explode(',', $product->images) : [];

        foreach ($request->input('removed_images', []) as $removed) {
            $this->deleteImage($removed);
            $gallery = array_diff($gallery, [$removed]);
        }

        $gallery = array_values($gallery);
        $freeSlots = max(0, self::MAX_GALLERY_IMAGES - count($gallery));

        foreach (array_slice($request->file('images', []), 0, $freeSlots) as $index => $file) {
            $gallery[] = $this->storeImage($file, now()->timestamp . '-' . ($index + 1) . '.' . $file->extension(), [204, 204]);
        }

        return $gallery;
    }

    private function storeImage(UploadedFile $image, string $fileName, array $thumbnailSize = [300, 300]): string
    {
        $this->uploads->storeImage($image, [
            ['path' => public_path(PhotoCopyService::PRODUCTS), 'cover' => [689, 689, 'center']],
            ['path' => public_path(PhotoCopyService::PRODUCT_THUMBNAILS), 'resize' => $thumbnailSize],
        ], $fileName);
        $this->photos->createDisplayCopy(PhotoCopyService::PRODUCTS, $fileName);

        return $fileName;
    }

    private function deleteImage(?string $fileName): void
    {
        $this->uploads->deletePublicFile(PhotoCopyService::PRODUCTS, $fileName, [PhotoCopyService::PRODUCT_THUMBNAILS]);
        $this->photos->deleteDisplayCopy(PhotoCopyService::PRODUCTS, $fileName);
    }
}
