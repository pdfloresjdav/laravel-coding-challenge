<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;

/**
 * Nested Eloquent Search Filter
 * 
 * This class provides a flexible filtering system that can apply filters across
 * multiple Eloquent model relationships using dot notation. It automatically
 * handles both direct model attributes and nested relationship filtering.
 * 
 * The filter supports:
 * - Direct model field filtering using where()
 * - Nested relationship filtering using whereHas()
 * - Dot notation for accessing related model attributes
 * 
 * @package App\Services
 * @author Laravel Coding Challenges
 * @version 1.0.0
 */
class NestedFilter
{
    /**
     * Apply filters to an Eloquent query builder
     * 
     * This method processes an array of filters and applies them to the query.
     * Fields with dot notation (e.g., 'patient.name') are treated as relationship
     * filters, while simple field names are applied directly to the current model.
     * 
     * @param Builder $query The Eloquent query builder instance
     * @param array $filters Associative array of field => value pairs to filter by
     * 
     * @return Builder The modified query builder for method chaining
     * 
     * @example
     * ```php
     * // Filter appointments with specific patient and location
     * $filters = [
     *     'patient.name' => 'John Doe',
     *     'location.city' => 'Dallas',
     *     'status' => 'confirmed'
     * ];
     * 
     * $appointments = NestedFilter::apply(Appointment::query(), $filters)->get();
     * ```
     * 
     * @example
     * ```php
     * // Complex filtering with multiple relationships
     * $filters = [
     *     'user.profile.role' => 'admin',
     *     'category.name' => 'urgent',
     *     'created_at' => '2024-01-01'
     * ];
     * 
     * $results = NestedFilter::apply(Task::query(), $filters)->paginate();
     * ```
     */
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
