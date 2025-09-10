<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;

class NestedFilter
{
    public static function apply(Builder $query, array $filters): Builder
    {
        foreach ($filters as $field => $value) {
            if (str_contains($field, '.')) {
                [$relation, $relField] = explode('.', $field, 2);
                $query->whereHas($relation, function($q) use ($relField, $value) {
                    $q->where($relField, $value);
                });
            } else {
                $query->where($field, $value);
            }
        }
        return $query;
    }
}
