<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /**
     * Apply ?sort=field or ?sort=-field from a whitelist.
     *
     * @param  array<string,string>  $allowed  public name => column
     */
    protected function applySort($query, array $allowed, string $default = '-id')
    {
        $sort = (string) request()->input('sort', $default);
        $desc = str_starts_with($sort, '-');
        $key = ltrim($sort, '-');
        $column = $allowed[$key] ?? $allowed[ltrim($default, '-')] ?? 'id';

        return $query->orderBy($column, $desc ? 'desc' : 'asc');
    }

    protected function like(string $term): string
    {
        return '%'.addcslashes($term, '%_\\').'%';
    }

    protected function perPage(): int
    {
        $max = (int) config('apollo.pagination.max', 100);
        $requested = (int) request()->integer('per_page', (int) config('apollo.pagination.default', 20));

        return max(1, min($max, $requested));
    }
}
