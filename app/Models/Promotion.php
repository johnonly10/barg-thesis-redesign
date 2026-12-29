<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Promotion extends Model
{
    public const KINDS = [
        'sale' => 'Sale price on products',
        'bundle' => 'Bundle of products',
        'coupon' => 'Coupon code',
    ];

    protected $fillable = [
        'name', 'description', 'kind', 'code', 'discount_type', 'value', 'min_spend', 'first_order_only', 'min_orders',
        'usage_limit', 'per_user_limit', 'starts_at', 'ends_at', 'is_active', 'is_featured',
    ];

    protected $casts = [
        'value' => 'float',
        'min_spend' => 'float',
        'first_order_only' => 'boolean',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'promotion_product');
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(PromotionRedemption::class);
    }

    public function scopeRunning(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public function status(): string
    {
        return match (true) {
            ! $this->is_active => 'Off',
            $this->ends_at?->isPast() ?? false => 'Ended',
            $this->starts_at?->isFuture() ?? false => 'Scheduled',
            default => 'Running',
        };
    }

    /** Amount taken off a price or total, never more than the amount itself. */
    public function discountOn(float $amount): float
    {
        $discount = $this->discount_type === 'percent' ? $amount * $this->value / 100 : $this->value;

        return round(min($discount, $amount), 2);
    }

    public function valueLabel(): string
    {
        $value = rtrim(rtrim(number_format($this->value, 2), '0'), '.');

        return $this->discount_type === 'percent' ? "{$value}% off" : "₱{$value} off";
    }
}
