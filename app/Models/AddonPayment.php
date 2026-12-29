<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AddonPayment extends Model
{
    use HasFactory;
    protected $table = 'addon_payments';
    protected $fillable =
    [
        'addon_id',
        'addon_reservation_id',
        'total',
        'status',
        'downpayment_amount'
    ];

    /** Statuses an add-on payment can move to from its current one. */
    public const STATUS_TRANSITIONS = [
        'unpaid' => ['downpayment', 'paid'],
        'downpayment' => ['downpayment', 'forfeit', 'paid'],
        'paid' => ['refunded', 'forfeit'],
        'forfeit' => [],
        'refunded' => [],
    ];

    public function canMoveTo(string $status): bool
    {
        return in_array($status, self::STATUS_TRANSITIONS[$this->status] ?? []);
    }

    public function addon()
    {
        return $this->belongsTo(Addon::class, 'addon_id');
    }

    public function reservation()
    {
        return $this->belongsTo(AddonReservation::class);
    }

    public function addonTransaction()
    {
        return $this->hasMany(AddonTransaction::class, 'addon_payment_id');
    }
}
