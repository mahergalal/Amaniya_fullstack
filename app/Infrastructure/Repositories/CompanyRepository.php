<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Repositories\CompanyRepositoryInterface;
use App\Domain\Entities\Company;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/**
 * Company Repository Implementation
 * 
 * Concrete implementation of CompanyRepositoryInterface using Eloquent ORM.
 */
class CompanyRepository implements CompanyRepositoryInterface
{
    /**
     * Find a company by ID.
     */
    public function findById(int $id): ?Company
    {
        return Company::find($id);
    }

    /**
     * Find a company by user ID.
     */
    public function findByUserId(int $userId): ?Company
    {
        return Company::where('user_id', $userId)->first();
    }

    /**
     * Get all companies.
     */
    public function getAll(): Collection
    {
        return Company::all();
    }

    /**
     * Create a new company.
     */
    public function create(array $data): Company
    {
        return Company::create($data);
    }

    /**
     * Update a company.
     */
    public function update(Company $company, array $data): Company
    {
        $company->update($data);
        return $company->fresh();
    }

    /**
     * Delete a company.
     */
    public function delete(Company $company): bool
    {
        return $company->delete();
    }

    /**
     * Find companies by industry.
     */
    public function findByIndustry(string $industry): Collection
    {
        return Company::where('industry', $industry)
            ->with('user')
            ->get();
    }

    /**
     * Find companies by location.
     */
    public function findByLocation(string $location): Collection
    {
        return Company::where('location', 'like', '%' . $location . '%')
            ->with('user')
            ->get();
    }

    /**
     * Find companies by size.
     */
    public function findBySize(string $size): Collection
    {
        return Company::where('size', $size)
            ->with('user')
            ->get();
    }

    /**
     * Search companies by multiple criteria.
     */
    public function search(array $criteria): Collection
    {
        $query = Company::query()->with('user');

        if (isset($criteria['industry'])) {
            $query->where('industry', $criteria['industry']);
        }

        if (isset($criteria['location'])) {
            $query->where('location', 'like', '%' . $criteria['location'] . '%');
        }

        if (isset($criteria['size'])) {
            $query->where('size', $criteria['size']);
        }

        if (isset($criteria['name'])) {
            $query->where('name', 'like', '%' . $criteria['name'] . '%');
        }

        return $query->get();
    }

    /**
     * Get companies with their jobs loaded.
     */
    public function getAllWithJobs(): Collection
    {
        return Company::with(['user', 'jobs'])->get();
    }

    /**
     * Get companies with active jobs count.
     */
    public function getAllWithActiveJobsCount(): Collection
    {
        return Company::withCount(['jobs as active_jobs_count' => function ($query) {
            $query->where('status', 'active');
        }])
        ->with('user')
        ->get();
    }

    /**
     * Get paginated companies with optional filtering.
     */
    public function getPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Company::query()->with('user');

        // Apply search filter
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('industry', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('description', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('location', 'LIKE', "%{$searchTerm}%");
            });
        }

        // Apply industry filter
        if (!empty($filters['industry'])) {
            $query->where('industry', $filters['industry']);
        }

        // Apply size filter
        if (!empty($filters['size'])) {
            $query->where('size', $filters['size']);
        }

        // Apply location filter
        if (!empty($filters['location'])) {
            $query->where('location', 'LIKE', "%{$filters['location']}%");
        }

        // Apply date range filters
        if (!empty($filters['founded_from'])) {
            $query->where('founded_at', '>=', $filters['founded_from']);
        }

        if (!empty($filters['founded_to'])) {
            $query->where('founded_at', '<=', $filters['founded_to']);
        }

        // Apply sorting
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortDirection = $filters['sort_direction'] ?? 'desc';
        
        // Validate sort field
        $allowedSortFields = ['created_at', 'updated_at', 'name', 'industry', 'size'];
        if (!in_array($sortBy, $allowedSortFields)) {
            $sortBy = 'created_at';
        }

        $query->orderBy($sortBy, $sortDirection);

        return $query->paginate($perPage);
    }
}
