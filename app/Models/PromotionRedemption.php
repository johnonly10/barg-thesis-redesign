<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Discount of a bundle or coupon on one order.
 */
class PromotionRedemption extends Model
{
    protected $fillable = ['promotion_id', 'order_id', 'user_id', 'label', 'amount'];

    protected $casts = ['amount' => 'float'];

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** A canceled order gives its use of the promotion back. */
    public function scopeCounted(Builder $query): Builder
    {
        return $query->whereRelation('order', 'status', '!=', 'canceled');
    }
}
