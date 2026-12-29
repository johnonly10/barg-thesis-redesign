<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Review extends Model
{
    protected $fillable = ['user_id', 'rating', 'comment', 'is_visible'];

    protected $casts = ['rating' => 'integer', 'is_visible' => 'boolean'];

    public function reviewable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    /** First name and initial, so that the full name of a customer is not published. */
    public function authorName(): string
    {
        $names = preg_split('/\s+/', trim($this->user?->name ?? '')) ?: [];
        $first = $names[0] ?? '';

        return $first === '' ? 'Customer' : $first . (count($names) > 1 ? ' ' . mb_substr(end($names), 0, 1) . '.' : '');
    }
}
