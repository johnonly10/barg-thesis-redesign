<?php

namespace App\Models;

use App\Models\Concerns\HasReviews;
use App\Services\Shared\PhotoCopyService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Vite;

class Product extends Model
{
    use HasFactory, HasReviews;

    protected $fillable = [
        'name',
        'slug',
        'sku',
        'short_description',
        'description',
        'price',
        'quantity',
        'stock_status',
        'featured',
        'image',
        'images',
        'sex',
        'category_id',
        'archived',
        'archived_at',
        'product_attribute_id',
        'low_stock_notified',
        'instock_quantity',
        'reorder_quantity',
        'outofstock_quantity',

    ];

    protected $casts = [
        'images' => 'array',
    ];
    protected $dates = ['archived_at'];

    public function scopeArchived($query)
    {
        return $query->where('archived', 1);
    }

    public function scopeNotArchived($query)
    {
        return $query->where('archived', 0);
    }


    public function orders()
    {
        return $this->belongsToMany(Order::class, 'order_items')->withPivot('quantity', 'price');
    }

    /** Address of the main photo in the size of the shop. */
    public function photoUrl(): string
    {
        return PhotoCopyService::url(PhotoCopyService::PRODUCTS, $this->image);
    }

    /** Photo without its background from resources/images/cutouts, for the few products that have one. */
    public function cutoutUrl(): ?string
    {
        $names = [$this->image, ...explode(',', implode(',', (array) $this->images))];
        $files = array_map(fn ($name) => 'resources/images/cutouts/' . pathinfo((string) $name, PATHINFO_FILENAME) . '.webp', $names);
        $file = collect($files)->first(fn ($file) => is_file(base_path($file)));

        return $file ? Vite::asset($file) : null;
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function attributes()
    {
        return $this->belongsToMany(ProductAttribute::class, 'product_attribute_values', 'product_id', 'product_attribute_id')
            ->withPivot('value', 'price', 'quantity', 'stock_status');
    }

    public function attributeValues()
    {
        return $this->hasMany(ProductAttributeValue::class, 'product_id');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    /** Selling price of everything on hand. */
    public function stockValue(): float
    {
        return (float) ($this->attributeValues->isNotEmpty()
            ? $this->attributeValues->sum(fn ($variant) => $variant->price * $variant->quantity)
            : $this->price * $this->quantity);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected $appends = ['current_stock'];


    public function getCurrentStockAttribute()
    {
        if ($this->attributeValues->isNotEmpty()) {
            return $this->attributeValues->sum('quantity');
        }

        return $this->quantity;
    }

    public function checkLowStock()
    {
        $lowStockThreshold = 20;

        if ($this->current_stock < $lowStockThreshold && !$this->low_stock_notified) {
            $this->low_stock_notified = true;
            $this->save();

            $this->notifyLowStock();
        }
    }

    public function scopeFilterBySex($query, string $sex)
    {
        if ($sex === 'male') {
            return $query->where(function ($q) {
                $q->where('sex', 'male')
                    ->orWhere('sex', 'all');
            });
        } elseif ($sex === 'female') {
            return $query->where(function ($q) {
                $q->where('sex', 'female')
                    ->orWhere('sex', 'all');
            });
        }

        return $query;
    }

    /** Everything a product card shows: category, variants, rating and pieces sold. */
    public function scopeForCards(Builder $query): Builder
    {
        return $query->with('category', 'attributeValues')
            ->withRating()
            ->withSum(['orderItems as sold_count' => fn (Builder $items) => $items->whereRelation('order', 'status', '!=', 'canceled')], 'quantity');
    }

    /** Has at least one piece left, on the product or on one of its variants. */
    public function scopeInStock(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->whereHas('attributeValues', fn (Builder $variant) => $variant->where('quantity', '>', 0))
            ->orWhere(fn (Builder $plain) => $plain->whereDoesntHave('attributeValues')->where('quantity', '>', 0)));
    }

    /** Pieces on sale; products with variants have their stock on the variants. */
    public function availableStock(): int
    {
        return (int) ($this->attributeValues->isNotEmpty() ? $this->attributeValues->sum('quantity') : $this->quantity);
    }

    /** Price as shown in lists, a range when the variants differ. */
    public function priceLabel(): string
    {
        $prices = $this->attributeValues->pluck('price')->filter();

        if ($prices->isEmpty()) {
            return '₱' . number_format($this->price, 2);
        }

        return $prices->map(fn ($price) => (float) $price)->unique()->sort()->values()
            ->pipe(fn ($sorted) => $sorted->count() > 1 ? collect([$sorted->first(), $sorted->last()]) : $sorted)
            ->map(fn ($price) => '₱' . number_format($price, 2))
            ->join(' - ');
    }
}
