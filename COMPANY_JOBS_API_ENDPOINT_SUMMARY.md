# Company Jobs API Endpoint Implementation

## Overview
Created a new dedicated API endpoint for companies to retrieve their own job postings with filtering, pagination, and proper authentication.

## New API Endpoint

### Endpoint Details
- **URL**: `GET /api/v1/me/company/jobs`
- **Authentication**: Required (JWT Bearer token)
- **Authorization**: Company Admin or HR Company users only
- **Route Name**: `me.company.jobs`

### Parameters
| Parameter | Type | Required | Description | Example |
|-----------|------|----------|-------------|---------|
| `page` | integer | No | Page number | `1` |
| `per_page` | integer | No | Items per page | `12` |
| `search` | string | No | Search term for job title or description | `"developer"` |
| `type` | string | No | Job type filter | `"full_time"` |
| `status` | string | No | Job status filter | `"active"` |

### Response Structure
```json
{
  "success": true,
  "message": "Company jobs retrieved successfully",
  "data": [
    {
      "id": 1,
      "title": "Senior Developer",
      "description": "Job description...",
      "type": "full_time",
      "status": "active",
      "location": "Riyadh, Saudi Arabia",
      "salary_min": 50000,
      "salary_max": 80000,
      "company_id": 1,
      "created_at": "2024-01-01T00:00:00.000000Z",
      "updated_at": "2024-01-01T00:00:00.000000Z",
      "applications_count": 5,
      "views_count": 25
    }
  ],
  "pagination": {
    "current_page": 1,
    "per_page": 12,
    "total": 25,
    "last_page": 3
  }
}
```

## Backend Implementation

### 1. JobController Method
**File**: `app/Http/Controllers/Api/V1/JobController.php`

Added `myCompanyJobs()` method with:
- User authentication and authorization checks
- Company ID extraction from authenticated user
- Search parameters processing
- Integration with existing JobService
- Comprehensive OpenAPI documentation

### 2. Route Configuration
**File**: `routes/api_v1.php`

Added route in the `/me/company` group:
```php
Route::get('jobs', [JobController::class, 'myCompanyJobs'])
    ->middleware('permission:jobs:view-own')
    ->name('me.company.jobs');
```

### 3. Existing Infrastructure
The implementation leverages existing infrastructure:
- **JobSearchDTO**: Already supports `company_id` filtering
- **JobRepository**: Already supports filtering by `company_id`
- **JobService**: Uses existing `searchJobs()` method
- **JobCollection**: Uses existing pagination resource

## Frontend Implementation

### 1. JobService Update
**File**: `frontend/src/app/core/services/job.service.ts`

Added new method:
```typescript
getCompanyJobs(params?: JobSearchParams): Observable<ApiResponse<Job[]>> {
  this.isLoading.set(true);
  return this.apiService.get<Job[]>('/me/company/jobs', params);
}
```

### 2. CompanyJobsComponent Update
**File**: `frontend/src/app/features/company/jobs/company-jobs.component.ts`

Updated `loadJobs()` method to:
- Use the new `getCompanyJobs()` method
- Remove manual `company_id` filtering (handled by backend)
- Maintain existing filtering and pagination logic

## Security Features

### 1. Authentication
- Requires valid JWT token
- User must be authenticated

### 2. Authorization
- Only Company Admin and HR Company users can access
- Automatically filters by authenticated user's company
- No access to other companies' jobs

### 3. Data Isolation
- Company ID is extracted from authenticated user
- Backend enforces company-specific filtering
- No possibility of accessing other companies' data

## Benefits

### 1. Performance
- Dedicated endpoint optimized for company use case
- Reduced data transfer (only company's jobs)
- Better caching potential

### 2. Security
- Automatic company isolation
- No need to pass company_id from frontend
- Reduced attack surface

### 3. Maintainability
- Clear separation of concerns
- Dedicated endpoint for company operations
- Better API documentation

### 4. User Experience
- Faster loading times
- More relevant data
- Better error handling

## Testing

### Test Script
Created `test_company_jobs_endpoint.php` for manual testing:
- Tests all query parameters
- Validates response structure
- Provides curl examples

### Usage
1. Start Laravel server: `php artisan serve`
2. Get valid JWT token for company user
3. Update token in test script
4. Run: `php test_company_jobs_endpoint.php`

## Migration Notes

### Frontend Changes
- Updated `CompanyJobsComponent` to use new endpoint
- Removed manual company filtering logic
- Maintained existing UI and functionality

### Backward Compatibility
- Existing general jobs endpoint remains unchanged
- No breaking changes to existing functionality
- Gradual migration possible

## Future Enhancements

### Potential Improvements
1. **Caching**: Add Redis caching for frequently accessed company jobs
2. **Analytics**: Add job performance metrics to response
3. **Bulk Operations**: Add bulk status update endpoints
4. **Export**: Add CSV/Excel export functionality
5. **Real-time Updates**: Add WebSocket support for real-time job updates

### API Versioning
- Current implementation uses v1
- Future enhancements can use v2 if needed
- Maintain backward compatibility

## Conclusion

The new company jobs endpoint provides a secure, efficient, and maintainable solution for companies to manage their job postings. It follows Laravel best practices and integrates seamlessly with the existing codebase while providing enhanced security and performance.
