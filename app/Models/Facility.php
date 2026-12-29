<?php

namespace App\Models;

use App\Models\Concerns\HasReviews;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class Facility extends Model
{
    use HasFactory, HasReviews;


    protected $fillable = [
        'name',
        'slug',
        'facility_type',
        'facility_selection_both',
        'description',
        'image',
        'images',
        'created_by',
        'rules_and_regulations',
        'requirements',
        'archived_at',
        'archived',
        'location',
        'amenities',
        'operating_hours',
        'status',
        'status_note',
    ];

    /** Every new facility can be booked. */
    protected $attributes = ['status' => 'available'];

    public function isUnderMaintenance(): bool
    {
        return $this->status === 'maintenance';
    }

    /** Amenities are kept as one text, separated by commas. */
    public function amenityList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->amenities))));
    }

    /** People the facility holds: the whole place, or all rooms together. */
    public function totalCapacity(): int
    {
        return (int) max($this->facilityAttributes->max('whole_capacity'), $this->facilityAttributes->sum('capacity'));
    }

    /**
     * A "both" facility that is booked per room.
     */
    public function isBookedByRoom(): bool
    {
        return $this->facility_type === 'both'
            && $this->facilityAttributes->whereNotNull('room_name')->whereNotNull('capacity')->isNotEmpty();
    }

    /**
     * A "both" facility without rooms, booked by capacity.
     */
    public function isBookedByCapacity(): bool
    {
        return $this->facility_type === 'both'
            && ! $this->isBookedByRoom()
            && $this->facilityAttributes->whereNull('room_name')->whereNull('capacity')->isNotEmpty();
    }

    /**
     * The attribute that holds the capacity of the whole place.
     */
    public function wholePlaceAttribute(): ?FacilityAttribute
    {
        return $this->facilityAttributes->first(fn ($attribute) => (int) $attribute->whole_capacity > 0);
    }

    public function facilityAttributes()
    {
        return $this->hasMany(FacilityAttribute::class);
    }

    public function prices()
    {
        return $this->hasMany(Price::class);
    }
    public function availabilities()
    {
        return $this->hasMany(Availability::class);
    }

    public function transaction()
    {
        return $this->hasMany(TransactionReservation::class);
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function individualPrice()
    {
        $price = $this->prices()->where('price_type', 'individual')->first();

        return $price ? $price->value : 0;
    }

    // public function wholePlace()
    // {
    //     $price = $this->prices()->where('price_type', 'whole')->first();

    //     return $price ? $price->value : 0;
    // }
    // public function addons()
    // {
    //     return $this->morphToMany(Addon::class, 'addonable');
    // }

    public function addons()
    {
        return $this->hasMany(Addon::class);
    }

    public function discounts()
    {
        return $this->belongsToMany(Discount::class, 'discount_facility', 'facility_id', 'discount_id');
    }
}
