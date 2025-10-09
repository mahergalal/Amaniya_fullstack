<?php

namespace App\Http\Traits;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * HasPagination Trait
 * 
 * Provides pagination functionality for controllers with consistent pagination metadata.
 */
trait HasPagination
{
    /**
     * Get pagination parameters from request
     *
     * @param Request $request
     * @return array
     */
    protected function getPaginationParams(Request $request): array
    {
        // Support both 'limit' and 'per_page' for backward compatibility
        $perPage = $request->get('limit', $request->get('per_page', 15));
        
        return [
            'page' => (int) $request->get('page', 1),
            'per_page' => (int) $perPage,
            'cursor' => $request->get('cursor'),
        ];
    }

    /**
     * Create pagination metadata
     *
     * @param LengthAwarePaginator $paginator
     * @return array
     */
    protected function createPaginationMetadata(LengthAwarePaginator $paginator): array
    {
        return [
            'total' => $paginator->total(),
            'cursor' => $paginator->hasMorePages() ? $paginator->nextPageUrl() : null
        ];
    }

    /**
     * Create pagination metadata for collections
     *
     * @param Collection $collection
     * @param int $total
     * @param string|null $nextCursor
     * @return array
     */
    protected function createCollectionPaginationMetadata(
        Collection $collection,
        int $total,
        ?string $nextCursor = null
    ): array {
        return [
            'total' => $total,
            'cursor' => $nextCursor
        ];
    }

    /**
     * Validate pagination parameters
     *
     * @param array $params
     * @return array
     */
    protected function validatePaginationParams(array $params): array
    {
        $page = max(1, $params['page']);
        $perPage = min(max(1, $params['per_page']), 100); // Limit to 100 items per page

        return [
            'page' => $page,
            'per_page' => $perPage,
            'cursor' => $params['cursor']
        ];
    }

    /**
     * Get offset for pagination
     *
     * @param int $page
     * @param int $perPage
     * @return int
     */
    protected function getOffset(int $page, int $perPage): int
    {
        return ($page - 1) * $perPage;
    }

    /**
     * Create a simple paginator for collections
     *
     * @param Collection $items
     * @param int $total
     * @param int $page
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    protected function createSimplePaginator(
        Collection $items,
        int $total,
        int $page,
        int $perPage
    ): LengthAwarePaginator {
        return new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'pageName' => 'page',
            ]
        );
    }
}
