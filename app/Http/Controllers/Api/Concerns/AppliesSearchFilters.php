<?php

namespace App\Http\Controllers\Api\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

trait AppliesSearchFilters
{
    /**
     * Apply exact-match filters for the given query parameters.
     *
     * @param  array<int, string>  $columns
     */
    protected function applyExactFilters(Builder $query, Request $request, array $columns): void
    {
        foreach ($columns as $column) {
            if ($request->filled($column)) {
                $query->where($column, $request->query($column));
            }
        }
    }

    /**
     * Apply case-insensitive partial-match filters for the given query parameters.
     *
     * @param  array<int, string>  $columns
     */
    protected function applyLikeFilters(Builder $query, Request $request, array $columns): void
    {
        foreach ($columns as $column) {
            if ($request->filled($column)) {
                $term = '%' . mb_strtolower((string) $request->query($column)) . '%';
                $query->whereRaw("LOWER({$column}) LIKE ?", [$term]);
            }
        }
    }

    /**
     * Apply a global keyword search (`q`) across multiple columns.
     *
     * @param  array<int, string>  $columns
     */
    protected function applyKeywordSearch(Builder $query, Request $request, array $columns): void
    {
        if (! $request->filled('q') || $columns === []) {
            return;
        }

        $term = '%' . mb_strtolower((string) $request->query('q')) . '%';
        $query->where(function (Builder $subQuery) use ($columns, $term): void {
            foreach ($columns as $index => $column) {
                $method = $index === 0 ? 'whereRaw' : 'orWhereRaw';
                $subQuery->{$method}("LOWER(CAST({$column} AS TEXT)) LIKE ?", [$term]);
            }
        });
    }

    /**
     * Return paginated results when `per_page` is provided, otherwise all rows.
     */
    protected function respondCollection(Builder $query, Request $request)
    {
        if ($request->filled('per_page')) {
            $perPage = max(1, min(100, (int) $request->query('per_page')));

            return response()->json($query->paginate($perPage));
        }

        return response()->json(['data' => $query->get()]);
    }
}
