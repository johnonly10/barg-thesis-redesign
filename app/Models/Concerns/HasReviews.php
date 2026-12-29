<?php

namespace App\Models\Concerns;

use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Reviews of a product or facility. Reviews hidden by an administrator are never counted.
 */
trait HasReviews
{
    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable')->where('is_visible', true);
    }

    /** Adds `rating` (average) and `reviews_count`. */
    public function scopeWithRating(Builder $query): Builder
    {
        return $query->withAvg('reviews as rating', 'rating')->withCount('reviews');
    }
}
