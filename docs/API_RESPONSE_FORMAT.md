# API Response Format Documentation

## Overview

This document describes the standardized API response format implemented across all endpoints in the Amaniya Job Platform API. The system provides consistent response structures, comprehensive filtering, search capabilities, and pagination.

## Response Format

All API responses follow a consistent structure:

```json
{
  "data": {}, // Response data (can be null for some operations)
  "message": "string", // Human-readable message
  "errors": [], // Array of error objects (only present on errors)
  "pagination": {} // Pagination metadata (only present for paginated responses)
}
```

### Success Response Example

```json
{
  "data": {
    "id": 1,
    "title": "Senior PHP Developer",
    "description": "We are looking for an experienced PHP developer...",
    "company": {
      "id": 1,
      "name": "Tech Corp Inc"
    }
  },
  "message": "Job retrieved successfully"
}
```

### Paginated Response Example

```json
{
  "data": [
    {
      "id": 1,
      "title": "Senior PHP Developer",
      "company": {
        "id": 1,
        "name": "Tech Corp Inc"
      }
    },
    {
      "id": 2,
      "title": "Frontend Developer",
      "company": {
        "id": 2,
        "name": "Web Solutions Ltd"
      }
    }
  ],
  "message": "Jobs retrieved successfully",
  "pagination": {
    "total": 150,
    "cursor": "https://api.example.com/v1/jobs?page=2"
  }
}
```

### Error Response Example

```json
{
  "errors": [
    {
      "message": "Validation failed",
      "code": "VALIDATION_ERROR",
      "details": "Field: email"
    }
  ],
  "message": "The given data was invalid."
}
```

## Error Codes

The API uses standardized error codes:

- `VALIDATION_ERROR` - Input validation failed
- `NOT_FOUND` - Resource not found
- `UNAUTHORIZED` - Authentication required
- `FORBIDDEN` - Insufficient permissions
- `SERVER_ERROR` - Internal server error

## Pagination

### Pagination Metadata

```json
{
  "pagination": {
    "total": 150,
    "cursor": "https://api.example.com/v1/jobs?page=2"
  }
}
```

### Pagination Parameters

- `page` - Page number (default: 1)
- `per_page` - Items per page (default: 15, max: 100)
- `cursor` - Next page cursor/URL

## Filtering and Search

### Common Query Parameters

All GET endpoints support these common parameters:

- `search` - Search term for text fields
- `sort_by` - Field to sort by
- `sort_direction` - Sort direction (`asc` or `desc`)
- `page` - Page number for pagination
- `per_page` - Items per page

### Job-Specific Filters

```
GET /api/v1/jobs?search=developer&type=full_time&location=remote&salary_min=50000&salary_max=100000&sort_by=created_at&sort_direction=desc&page=1&per_page=20
```

Available filters:
- `type` - Job type (`full_time`, `part_time`, `contract`, `freelance`)
- `location` - Job location
- `salary_min` - Minimum salary
- `salary_max` - Maximum salary
- `company_id` - Company ID
- `status` - Job status (`active`, `inactive`, `closed`)
- `experience_level` - Required experience level
- `remote` - Remote work availability (`true`/`false`)
- `posted_from` - Posted date from (YYYY-MM-DD)
- `posted_to` - Posted date to (YYYY-MM-DD)

### Worker Profile Filters

```
GET /api/v1/worker-profiles?search=php&skills=PHP,Laravel&nationality=American&min_experience=2&max_experience=10&education=Bachelor
```

Available filters:
- `skills` - Comma-separated skills
- `nationality` - Worker nationality
- `min_experience` - Minimum years of experience
- `max_experience` - Maximum years of experience
- `education` - Education level
- `location` - Worker location
- `availability` - Availability status

### Company Filters

```
GET /api/v1/companies?search=tech&industry=Technology&size=medium&location=New York
```

Available filters:
- `industry` - Company industry
- `size` - Company size (`startup`, `small`, `medium`, `large`, `enterprise`)
- `location` - Company location
- `founded_from` - Founded date from (YYYY-MM-DD)
- `founded_to` - Founded date to (YYYY-MM-DD)

### Application Filters

```
GET /api/v1/applications?status=pending&job_id=1&applied_from=2024-01-01&applied_to=2024-12-31
```

Available filters:
- `status` - Application status (`pending`, `reviewed`, `accepted`, `rejected`)
- `job_id` - Job ID
- `user_id` - User ID
- `company_id` - Company ID
- `applied_from` - Applied date from (YYYY-MM-DD)
- `applied_to` - Applied date to (YYYY-MM-DD)

## Implementation Guide

### Using the Base Controller

All controllers should extend `BaseController` to inherit common functionality:

```php
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Resources\JobResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JobController extends BaseController
{
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Job::query();
            
            // Apply filtering and pagination
            $jobs = $this->applyJobFiltering($query, $request);
            $paginatedJobs = $jobs->paginate($request->get('per_page', 15));
            
            return $this->success(
                JobResource::collection($paginatedJobs->items()),
                'Jobs retrieved successfully',
                200,
                $this->createPaginationMetadata($paginatedJobs)
            );
            
        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve jobs', $e->getMessage());
        }
    }
}
```

### Custom Filtering

For custom filtering logic, use the provided traits:

```php
use App\Http\Traits\HasApiResponse;
use App\Http\Traits\HasPagination;
use App\Http\Traits\HasFiltering;

class CustomController extends Controller
{
    use HasApiResponse, HasPagination, HasFiltering;
    
    public function index(Request $request): JsonResponse
    {
        $query = Model::query();
        
        // Get filter parameters
        $filters = $this->getFilterParams($request, ['custom_field']);
        
        // Apply custom filtering
        if (!empty($filters['custom_field'])) {
            $query->where('custom_field', $filters['custom_field']);
        }
        
        // Apply pagination
        $results = $query->paginate($request->get('per_page', 15));
        
        return $this->success(
            $results->items(),
            'Data retrieved successfully',
            200,
            $this->createPaginationMetadata($results)
        );
    }
}
```

### Response Methods

The `HasApiResponse` trait provides these methods:

- `success($data, $message, $statusCode, $pagination)` - Success response
- `created($data, $message)` - Created response (201)
- `noContent($message)` - No content response (204)
- `error($errors, $message, $statusCode)` - Error response
- `singleError($message, $code, $details, $statusCode)` - Single error
- `validationError($errors, $message)` - Validation error (422)
- `notFound($resource)` - Not found error (404)
- `unauthorized($message)` - Unauthorized error (401)
- `forbidden($message)` - Forbidden error (403)
- `serverError($message, $details)` - Server error (500)

## Swagger Documentation

The API includes comprehensive Swagger documentation with the new response schemas. The schemas are defined in `app/Http/Resources/SwaggerSchemas.php` and can be referenced in controller annotations:

```php
/**
 * @OA\Get(
 *     path="/api/v1/jobs",
 *     @OA\Response(
 *         response=200,
 *         description="Jobs retrieved successfully",
 *         @OA\JsonContent(ref="#/components/schemas/response.Paginated")
 *     ),
 *     @OA\Response(
 *         response=422,
 *         description="Validation error",
 *         @OA\JsonContent(ref="#/components/schemas/response.ValidationError")
 *     )
 * )
 */
```

## Performance Considerations

1. **Pagination Limits**: Maximum 100 items per page to prevent performance issues
2. **Index Optimization**: Ensure database indexes exist for commonly filtered fields
3. **Query Optimization**: Use eager loading to prevent N+1 queries
4. **Caching**: Consider caching frequently accessed data

## Migration Guide

To migrate existing endpoints to the new format:

1. Extend `BaseController` instead of `Controller`
2. Replace manual response building with trait methods
3. Add filtering parameters to existing endpoints
4. Update Swagger documentation with new schemas
5. Test all endpoints to ensure consistent behavior

## Examples

### Complete Job Listing Endpoint

```php
public function index(Request $request): JsonResponse
{
    try {
        $query = Job::with(['company', 'applications']);
        
        // Apply comprehensive filtering
        $jobs = $this->applyJobFiltering($query, $request);
        
        // Get pagination parameters
        $perPage = min($request->get('per_page', 15), 100);
        $paginatedJobs = $jobs->paginate($perPage);
        
        return $this->success(
            JobResource::collection($paginatedJobs->items()),
            'Jobs retrieved successfully',
            200,
            $this->createPaginationMetadata($paginatedJobs)
        );
        
    } catch (\Exception $e) {
        return $this->serverError('Failed to retrieve jobs', $e->getMessage());
    }
}
```

This implementation provides:
- Consistent response format
- Comprehensive filtering and search
- Proper pagination
- Error handling
- Performance optimization
- Full Swagger documentation
