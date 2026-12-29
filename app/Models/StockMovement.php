<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One change of the stock of a product or variant. Rows are only added, never changed.
 */
class StockMovement extends Model
{
    public const TYPES = [
        'opening' => 'Opening stock',
        'stock_in' => 'Stock in',
        'stock_out' => 'Stock out',
        'adjustment' => 'Adjustment',
        'sale' => 'Order',
        'return' => 'Order canceled',
        'archive' => 'Variant archived',
        'restore' => 'Variant restored',
    ];

    public const TONES = [
        'opening' => 'secondary',
        'stock_in' => 'success',
        'stock_out' => 'danger',
        'adjustment' => 'warning',
        'sale' => 'primary',
        'return' => 'info',
        'archive' => 'secondary',
        'restore' => 'secondary',
    ];

    protected $fillable = [
        'product_id',
        'variant_id',
        'type',
        'change',
        'quantity_before',
        'quantity_after',
        'reason',
        'reference',
        'order_id',
        'user_id',
    ];

    protected $casts = [
        'change' => 'integer',
        'quantity_before' => 'integer',
        'quantity_after' => 'integer',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductAttributeValue::class, 'variant_id')->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['type'] ?? null, fn (Builder $q, $type) => $q->whereIn('type', (array) $type))
            ->when($filters['product'] ?? null, fn (Builder $q, $id) => $q->where('product_id', $id))
            ->when($filters['category'] ?? null, fn (Builder $q, $id) => $q->whereRelation('product', 'category_id', $id))
            ->when($filters['search'] ?? null, fn (Builder $q, $term) => $q->where(fn (Builder $any) => $any
                ->whereAny(['reason', 'reference'], 'like', "%{$term}%")
                ->orWhereHas('product', fn (Builder $product) => $product->whereAny(['name', 'sku'], 'like', "%{$term}%"))))
            ->when($filters['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date));
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function itemName(): string
    {
        return ($this->product->name ?? 'Deleted product') . ($this->variant ? " ({$this->variant->value})" : '');
    }
}
