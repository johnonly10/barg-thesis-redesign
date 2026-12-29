<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Adds a "search" scope that looks for a term in the columns listed in searchableColumns().
 */
trait Searchable
{
    /** @return string[] */
    abstract protected function searchableColumns(): array;

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, fn (Builder $query) => $query
            ->whereAny($this->qualifyColumns($this->searchableColumns()), 'like', "%{$term}%"));
    }
}
