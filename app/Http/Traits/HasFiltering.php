<?php

namespace App\Http\Traits;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * HasFiltering Trait
 * 
 * Provides filtering and search functionality for controllers.
 */
trait HasFiltering
{
    /**
     * Get search and filter parameters from request
     *
     * @param Request $request
     * @param array $allowedFilters
     * @return array
     */
    protected function getFilterParams(Request $request, array $allowedFilters = []): array
    {
        $filters = [];
        
        // Get search parameter
        if ($request->has('search') && !empty($request->get('search'))) {
            $filters['search'] = $request->get('search');
        }

        // Get allowed filter parameters
        foreach ($allowedFilters as $filter) {
            if ($request->has($filter) && !empty($request->get($filter))) {
                $filters[$filter] = $request->get($filter);
            }
        }

        // Get sorting parameters
        if ($request->has('sort_by') && !empty($request->get('sort_by'))) {
            $filters['sort_by'] = $request->get('sort_by');
        }

        // Support both 'sort' and 'sort_direction' for backward compatibility
        $sortDirection = $request->get('sort', $request->get('sort_direction'));
        if ($sortDirection && in_array($sortDirection, ['asc', 'desc'])) {
            $filters['sort_direction'] = $sortDirection;
        }

        return $filters;
    }

    /**
     * Apply search to query builder
     *
     * @param Builder $query
     * @param string $searchTerm
     * @param array $searchFields
     * @return Builder
     */
    protected function applySearch(Builder $query, string $searchTerm, array $searchFields): Builder
    {
        return $query->where(function ($q) use ($searchTerm, $searchFields) {
            foreach ($searchFields as $field) {
                $q->orWhere($field, 'LIKE', "%{$searchTerm}%");
            }
        });
    }

    /**
     * Apply filters to query builder
     *
     * @param Builder $query
     * @param array $filters
     * @param array $filterMappings
     * @return Builder
     */
    protected function applyFilters(Builder $query, array $filters, array $filterMappings = []): Builder
    {
        foreach ($filters as $key => $value) {
            if ($key === 'search' || $key === 'sort_by' || $key === 'sort_direction') {
                continue; // Skip non-filter parameters
            }

            $field = $filterMappings[$key] ?? $key;

            // Handle different filter types
            if (is_array($value)) {
                // Array values (e.g., multiple selections)
                $query->whereIn($field, $value);
            } elseif (Str::contains($value, ',')) {
                // Comma-separated values
                $values = array_map('trim', explode(',', $value));
                $query->whereIn($field, $values);
            } elseif (Str::contains($key, '_min')) {
                // Minimum value filter
                $actualField = str_replace('_min', '', $key);
                $query->where($actualField, '>=', $value);
            } elseif (Str::contains($key, '_max')) {
                // Maximum value filter
                $actualField = str_replace('_max', '', $key);
                $query->where($actualField, '<=', $value);
            } elseif (Str::contains($key, '_from')) {
                // Date range from
                $actualField = str_replace('_from', '', $key);
                $query->where($actualField, '>=', $value);
            } elseif (Str::contains($key, '_to')) {
                // Date range to
                $actualField = str_replace('_to', '', $key);
                $query->where($actualField, '<=', $value);
            } else {
                // Exact match
                $query->where($field, $value);
            }
        }

        return $query;
    }

    /**
     * Apply sorting to query builder
     *
     * @param Builder $query
     * @param array $filters
     * @param array $allowedSortFields
     * @param string $defaultSort
     * @return Builder
     */
    protected function applySorting(
        Builder $query,
        array $filters,
        array $allowedSortFields = [],
        string $defaultSort = 'created_at'
    ): Builder {
        $sortBy = $filters['sort_by'] ?? $defaultSort;
        $sortDirection = $filters['sort_direction'] ?? 'desc';

        // Validate sort field
        if (!empty($allowedSortFields) && !in_array($sortBy, $allowedSortFields)) {
            $sortBy = $defaultSort;
        }

        return $query->orderBy($sortBy, $sortDirection);
    }

    /**
     * Get common filter parameters for jobs
     *
     * @param Request $request
     * @return array
     */
    protected function getJobFilterParams(Request $request): array
    {
        $allowedFilters = [
            'type',
            'category',
            'location',
            'salary_min',
            'salary_max',
            'company_id',
            'status',
            'experience_level',
            'remote',
            'posted_from',
            'posted_to'
        ];

        return $this->getFilterParams($request, $allowedFilters);
    }

    /**
     * Get common filter parameters for worker profiles
     *
     * @param Request $request
     * @return array
     */
    protected function getWorkerProfileFilterParams(Request $request): array
    {
        $allowedFilters = [
            'skills',
            'nationality',
            'min_experience',
            'max_experience',
            'education',
            'location',
            'availability'
        ];

        return $this->getFilterParams($request, $allowedFilters);
    }

    /**
     * Get common filter parameters for companies
     *
     * @param Request $request
     * @return array
     */
    protected function getCompanyFilterParams(Request $request): array
    {
        $allowedFilters = [
            'industry',
            'size',
            'location',
            'founded_from',
            'founded_to'
        ];

        return $this->getFilterParams($request, $allowedFilters);
    }

    /**
     * Get common filter parameters for applications
     *
     * @param Request $request
     * @return array
     */
    protected function getApplicationFilterParams(Request $request): array
    {
        $allowedFilters = [
            'status',
            'job_id',
            'user_id',
            'applied_from',
            'applied_to',
            'company_id'
        ];

        return $this->getFilterParams($request, $allowedFilters);
    }

    /**
     * Apply job-specific filters
     *
     * @param Builder $query
     * @param array $filters
     * @return Builder
     */
    protected function applyJobFilters(Builder $query, array $filters): Builder
    {
        $filterMappings = [
            'company_id' => 'company_id',
            'type' => 'type',
            'category' => 'category',
            'location' => 'location',
            'status' => 'status',
            'experience_level' => 'experience_level',
            'remote' => 'remote',
        ];

        return $this->applyFilters($query, $filters, $filterMappings);
    }

    /**
     * Apply worker profile-specific filters
     *
     * @param Builder $query
     * @param array $filters
     * @return Builder
     */
    protected function applyWorkerProfileFilters(Builder $query, array $filters): Builder
    {
        $filterMappings = [
            'nationality' => 'nationality',
            'education' => 'education',
            'location' => 'location',
            'availability' => 'availability',
        ];

        return $this->applyFilters($query, $filters, $filterMappings);
    }

    /**
     * Apply company-specific filters
     *
     * @param Builder $query
     * @param array $filters
     * @return Builder
     */
    protected function applyCompanyFilters(Builder $query, array $filters): Builder
    {
        $filterMappings = [
            'industry' => 'industry',
            'size' => 'size',
            'location' => 'location',
        ];

        return $this->applyFilters($query, $filters, $filterMappings);
    }

    /**
     * Apply application-specific filters
     *
     * @param Builder $query
     * @param array $filters
     * @return Builder
     */
    protected function applyApplicationFilters(Builder $query, array $filters): Builder
    {
        $filterMappings = [
            'status' => 'status',
            'job_id' => 'job_id',
            'user_id' => 'user_id',
            'company_id' => 'company_id',
        ];

        return $this->applyFilters($query, $filters, $filterMappings);
    }
}
