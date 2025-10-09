<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\HasApiResponse;
use App\Http\Traits\HasPagination;
use App\Http\Traits\HasFiltering;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Base Controller
 * 
 * Provides common functionality for all API controllers including
 * consistent response formatting, pagination, and filtering.
 */
abstract class BaseController extends Controller
{
    use HasApiResponse, HasPagination, HasFiltering;

    /**
     * Apply common filtering and pagination to a query
     *
     * @param Builder $query
     * @param Request $request
     * @param array $searchFields
     * @param array $allowedFilters
     * @param array $filterMappings
     * @param array $allowedSortFields
     * @param string $defaultSort
     * @return LengthAwarePaginator
     */
    protected function applyFilteringAndPagination(
        Builder $query,
        Request $request,
        array $searchFields = [],
        array $allowedFilters = [],
        array $filterMappings = [],
        array $allowedSortFields = [],
        string $defaultSort = 'created_at'
    ): LengthAwarePaginator {
        // Get filter parameters
        $filters = $this->getFilterParams($request, $allowedFilters);
        
        // Apply search
        if (!empty($filters['search']) && !empty($searchFields)) {
            $query = $this->applySearch($query, $filters['search'], $searchFields);
        }
        
        // Apply filters
        if (!empty($filterMappings)) {
            $query = $this->applyFilters($query, $filters, $filterMappings);
        }
        
        // Apply sorting
        $query = $this->applySorting($query, $filters, $allowedSortFields, $defaultSort);
        
        // Get pagination parameters
        $paginationParams = $this->getPaginationParams($request);
        $validatedParams = $this->validatePaginationParams($paginationParams);
        
        // Apply pagination
        return $query->paginate(
            $validatedParams['per_page'],
            ['*'],
            'page',
            $validatedParams['page']
        );
    }

    /**
     * Get standardized filter parameters for jobs
     *
     * @param Request $request
     * @return array
     */
    protected function getJobFilters(Request $request): array
    {
        return $this->getJobFilterParams($request);
    }

    /**
     * Get standardized filter parameters for worker profiles
     *
     * @param Request $request
     * @return array
     */
    protected function getWorkerProfileFilters(Request $request): array
    {
        return $this->getWorkerProfileFilterParams($request);
    }

    /**
     * Get standardized filter parameters for companies
     *
     * @param Request $request
     * @return array
     */
    protected function getCompanyFilters(Request $request): array
    {
        return $this->getCompanyFilterParams($request);
    }

    /**
     * Get standardized filter parameters for applications
     *
     * @param Request $request
     * @return array
     */
    protected function getApplicationFilters(Request $request): array
    {
        return $this->getApplicationFilterParams($request);
    }

    /**
     * Apply job-specific filtering to a query
     *
     * @param Builder $query
     * @param Request $request
     * @return Builder
     */
    protected function applyJobFiltering(Builder $query, Request $request): Builder
    {
        $filters = $this->getJobFilters($request);
        
        // Apply search
        if (!empty($filters['search'])) {
            $searchFields = ['title', 'description', 'requirements', 'location'];
            $query = $this->applySearch($query, $filters['search'], $searchFields);
        }
        
        // Apply filters
        $query = $this->applyJobFilters($query, $filters);
        
        // Apply sorting
        $allowedSortFields = ['created_at', 'updated_at', 'title', 'salary_min', 'salary_max'];
        $query = $this->applySorting($query, $filters, $allowedSortFields, 'created_at');
        
        return $query;
    }

    /**
     * Apply worker profile-specific filtering to a query
     *
     * @param Builder $query
     * @param Request $request
     * @return Builder
     */
    protected function applyWorkerProfileFiltering(Builder $query, Request $request): Builder
    {
        $filters = $this->getWorkerProfileFilters($request);
        
        // Apply search
        if (!empty($filters['search'])) {
            $searchFields = ['nationality', 'education', 'skills'];
            $query = $this->applySearch($query, $filters['search'], $searchFields);
        }
        
        // Apply filters
        $query = $this->applyWorkerProfileFilters($query, $filters);
        
        // Apply sorting
        $allowedSortFields = ['created_at', 'updated_at', 'experience', 'nationality'];
        $query = $this->applySorting($query, $filters, $allowedSortFields, 'created_at');
        
        return $query;
    }

    /**
     * Apply company-specific filtering to a query
     *
     * @param Builder $query
     * @param Request $request
     * @return Builder
     */
    protected function applyCompanyFiltering(Builder $query, Request $request): Builder
    {
        $filters = $this->getCompanyFilters($request);
        
        // Apply search
        if (!empty($filters['search'])) {
            $searchFields = ['name', 'industry', 'description', 'location'];
            $query = $this->applySearch($query, $filters['search'], $searchFields);
        }
        
        // Apply filters
        $query = $this->applyCompanyFilters($query, $filters);
        
        // Apply sorting
        $allowedSortFields = ['created_at', 'updated_at', 'name', 'industry'];
        $query = $this->applySorting($query, $filters, $allowedSortFields, 'created_at');
        
        return $query;
    }

    /**
     * Apply application-specific filtering to a query
     *
     * @param Builder $query
     * @param Request $request
     * @return Builder
     */
    protected function applyApplicationFiltering(Builder $query, Request $request): Builder
    {
        $filters = $this->getApplicationFilters($request);
        
        // Apply search
        if (!empty($filters['search'])) {
            $searchFields = ['status', 'cover_letter'];
            $query = $this->applySearch($query, $filters['search'], $searchFields);
        }
        
        // Apply filters
        $query = $this->applyApplicationFilters($query, $filters);
        
        // Apply sorting
        $allowedSortFields = ['created_at', 'updated_at', 'status'];
        $query = $this->applySorting($query, $filters, $allowedSortFields, 'created_at');
        
        return $query;
    }
}
