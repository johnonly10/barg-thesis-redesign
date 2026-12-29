<?php

namespace App\Services\Concerns;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

trait PaginatesCollections
{
    /**
     * Paginate an in-memory collection while keeping the current URL and query string.
     */
    protected function paginateCollection(Collection $items, int $perPage, $page = null, bool $resetKeys = true): LengthAwarePaginator
    {
        $page ??= Paginator::resolveCurrentPage();
        $slice = $items->forPage($page, $perPage);

        return new LengthAwarePaginator(
            $resetKeys ? $slice->values() : $slice,
            $items->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }
}
