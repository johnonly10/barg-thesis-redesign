<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;
    protected $fillable = ['user_id', 'total', 'reservation_date', 'time_slot', 'status', 'picked_up_date', 'canceled_date',  'updated_by', 'canceled_reason'];

    protected $casts = [
        'canceled_date' => 'datetime',
        'picked_up_date' => 'datetime',
    ];

    public function scopePaid(Builder $query): Builder
    {
        return $query->whereHas('transaction', fn (Builder $transaction) => $transaction->where('status', 'paid'));
    }

    /** Revenue only counts orders that were claimed and paid. */
    public function scopeEarned(Builder $query): Builder
    {
        return $query->where('orders.status', 'pickedup')->paid();
    }

    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->whereDoesntHave('transaction', fn (Builder $transaction) => $transaction->where('status', 'paid'));
    }

    /**
     * Number of orders for each of the given statuses, zero included.
     */
    public static function countByStatus(array $statuses): array
    {
        $counts = static::whereIn('status', $statuses)
            ->groupBy('status')
            ->selectRaw('status, count(*) as total')
            ->pluck('total', 'status');

        return array_map(
            fn (string $status) => (int) ($counts[$status] ?? 0),
            array_combine($statuses, $statuses)
        );
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Discounts of bundles and coupons; sale prices are already in the price of the items. */
    public function discounts()
    {
        return $this->hasMany(PromotionRedemption::class);
    }

    public function transaction()
    {
        return $this->hasOne(Transaction::class);
    }
}
