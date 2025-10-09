# API Endpoint Parameters Documentation

## Overview

This document lists all supported query parameters for GET endpoints in the Amaniya Job Platform API. All endpoints now support consistent pagination, filtering, and sorting parameters.

## Common Parameters

All GET endpoints support these common parameters:

| Parameter | Type | Description | Default | Example |
|-----------|------|-------------|---------|---------|
| `page` | integer | Page number for pagination | 1 | `?page=2` |
| `limit` | integer | Items per page (max 100) | 15 | `?limit=20` |
| `per_page` | integer | Alternative to limit (backward compatibility) | 15 | `?per_page=20` |
| `sort_by` | string | Field to sort by | varies by endpoint | `?sort_by=created_at` |
| `sort` | string | Sort direction (asc/desc) | desc | `?sort=asc` |
| `sort_direction` | string | Alternative to sort (backward compatibility) | desc | `?sort_direction=asc` |

## Job Endpoints

### GET /api/v1/jobs

**Description**: Get paginated list of jobs with filtering and search

**Parameters**:
| Parameter | Type | Description | Example |
|-----------|------|-------------|---------|
| `search` | string | Search in title, description, requirements, location | `?search=developer` |
| `type` | string | Job type (full_time, part_time, contract, freelance) | `?type=full_time` |
| `location` | string | Job location | `?location=remote` |
| `salary_min` | integer | Minimum salary | `?salary_min=50000` |
| `salary_max` | integer | Maximum salary | `?salary_max=100000` |
| `company_id` | integer | Company ID | `?company_id=1` |
| `status` | string | Job status (active, inactive, closed) | `?status=active` |
| `experience_level` | string | Required experience level | `?experience_level=senior` |
| `remote` | boolean | Remote work availability | `?remote=true` |
| `posted_from` | date | Posted date from (YYYY-MM-DD) | `?posted_from=2024-01-01` |
| `posted_to` | date | Posted date to (YYYY-MM-DD) | `?posted_to=2024-12-31` |

**Sortable Fields**: `created_at`, `updated_at`, `title`, `salary_min`, `salary_max`

**Example**:
```
GET /api/v1/jobs?search=developer&type=full_time&salary_min=50000&location=remote&sort_by=created_at&sort=desc&page=1&limit=20
```

### GET /api/v1/jobs/search

**Description**: Advanced job search with same parameters as above

### GET /api/v1/jobs/recent

**Description**: Get recent jobs (last 7 days) - no additional parameters

### GET /api/v1/jobs/{id}

**Description**: Get specific job details - no query parameters

## Worker Profile Endpoints

### GET /api/v1/worker-profiles

**Description**: Get paginated list of worker profiles with filtering

**Parameters**:
| Parameter | Type | Description | Example |
|-----------|------|-------------|---------|
| `search` | string | Search in nationality, education, location | `?search=engineer` |
| `skills` | string | Comma-separated skills | `?skills=PHP,Laravel,JavaScript` |
| `nationality` | string | Worker nationality | `?nationality=American` |
| `min_experience` | integer | Minimum years of experience | `?min_experience=2` |
| `max_experience` | integer | Maximum years of experience | `?max_experience=10` |
| `education` | string | Education level | `?education=Bachelor` |
| `location` | string | Worker location | `?location=New York` |
| `availability` | string | Availability status | `?availability=available` |

**Sortable Fields**: `created_at`, `updated_at`, `experience`, `nationality`

**Example**:
```
GET /api/v1/worker-profiles?skills=PHP,Laravel&min_experience=2&nationality=American&sort_by=experience&sort=desc&page=1&limit=15
```

### GET /api/v1/worker-profiles/{id}

**Description**: Get specific worker profile - no query parameters

## Company Endpoints

### GET /api/v1/companies

**Description**: Get paginated list of companies with filtering

**Parameters**:
| Parameter | Type | Description | Example |
|-----------|------|-------------|---------|
| `search` | string | Search in name, industry, description, location | `?search=tech` |
| `industry` | string | Company industry | `?industry=Technology` |
| `size` | string | Company size (startup, small, medium, large, enterprise) | `?size=medium` |
| `location` | string | Company location | `?location=New York` |
| `founded_from` | date | Founded date from (YYYY-MM-DD) | `?founded_from=2020-01-01` |
| `founded_to` | date | Founded date to (YYYY-MM-DD) | `?founded_to=2024-12-31` |

**Sortable Fields**: `created_at`, `updated_at`, `name`, `industry`, `size`

**Example**:
```
GET /api/v1/companies?search=tech&industry=Technology&size=medium&sort_by=name&sort=asc&page=1&limit=20
```

### GET /api/v1/companies/{id}

**Description**: Get specific company details - no query parameters

## Application Endpoints

### GET /api/v1/applications

**Description**: Get paginated list of applications (role-based access)

**Parameters**:
| Parameter | Type | Description | Example |
|-----------|------|-------------|---------|
| `search` | string | Search in status, cover_letter | `?search=pending` |
| `status` | string | Application status (pending, reviewed, accepted, rejected) | `?status=pending` |
| `job_id` | integer | Job ID | `?job_id=1` |
| `worker_id` | integer | Worker/User ID | `?worker_id=1` |
| `company_id` | integer | Company ID | `?company_id=1` |
| `applied_from` | date | Applied date from (YYYY-MM-DD) | `?applied_from=2024-01-01` |
| `applied_to` | date | Applied date to (YYYY-MM-DD) | `?applied_to=2024-12-31` |

**Sortable Fields**: `created_at`, `updated_at`, `status`

**Example**:
```
GET /api/v1/applications?status=pending&job_id=1&sort_by=created_at&sort=desc&page=1&limit=15
```

### GET /api/v1/applications/{id}

**Description**: Get specific application details - no query parameters

## Notification Endpoints

### GET /api/v1/notifications

**Description**: Get paginated list of user notifications

**Parameters**:
| Parameter | Type | Description | Example |
|-----------|------|-------------|---------|
| `sort_by` | string | Field to sort by | `?sort_by=created_at` |
| `sort` | string | Sort direction (asc/desc) | `?sort=desc` |

**Sortable Fields**: `created_at`, `updated_at`, `read_at`

**Example**:
```
GET /api/v1/notifications?sort_by=created_at&sort=desc&page=1&limit=20
```

### GET /api/v1/notifications/unread

**Description**: Get unread notifications - no query parameters

### GET /api/v1/notifications/statistics

**Description**: Get notification statistics - no query parameters

## Response Format

All endpoints return responses in the following format:

### Success Response
```json
{
  "data": [...],
  "message": "Items retrieved successfully",
  "pagination": {
    "total": 150,
    "cursor": "https://api.example.com/v1/endpoint?page=2"
  }
}
```

### Error Response
```json
{
  "errors": [
    {
      "message": "Error message",
      "code": "ERROR_CODE",
      "details": "Additional details"
    }
  ],
  "message": "Error summary"
}
```

## Parameter Validation

- **Page**: Must be positive integer (minimum 1)
- **Limit/Per Page**: Must be between 1 and 100
- **Sort Direction**: Must be 'asc' or 'desc'
- **Date Parameters**: Must be in YYYY-MM-DD format
- **Boolean Parameters**: Must be 'true' or 'false'

## Backward Compatibility

The API supports both new and old parameter names for backward compatibility:

- `limit` and `per_page` (both supported)
- `sort` and `sort_direction` (both supported)

## Performance Notes

- Maximum 100 items per page to prevent performance issues
- Database indexes are recommended for commonly filtered fields
- Use specific filters to reduce result set size
- Pagination cursor provides efficient navigation for large datasets
