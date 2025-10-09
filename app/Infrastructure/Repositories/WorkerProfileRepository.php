<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Repositories\WorkerProfileRepositoryInterface;
use App\Domain\Entities\WorkerProfile;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Worker Profile Repository Implementation
 * 
 * Concrete implementation of WorkerProfileRepositoryInterface using Eloquent ORM.
 */
class WorkerProfileRepository implements WorkerProfileRepositoryInterface
{
    /**
     * Find a worker profile by ID.
     */
    public function findById(int $id): ?WorkerProfile
    {
        return WorkerProfile::find($id);
    }

    /**
     * Find a worker profile by user ID.
     */
    public function findByUserId(int $userId): ?WorkerProfile
    {
        return WorkerProfile::where('user_id', $userId)->first();
    }

    /**
     * Get all worker profiles.
     */
    public function getAll(): Collection
    {
        return WorkerProfile::all();
    }

    /**
     * Create a new worker profile.
     */
    public function create(array $data): WorkerProfile
    {
        return WorkerProfile::create($data);
    }

    /**
     * Update a worker profile.
     */
    public function update(WorkerProfile $profile, array $data): WorkerProfile
    {
        $profile->update($data);
        return $profile->fresh();
    }

    /**
     * Delete a worker profile.
     */
    public function delete(WorkerProfile $profile): bool
    {
        return $profile->delete();
    }

    /**
     * Find profiles by skills.
     */
    public function findBySkills(array $skills): Collection
    {
        $query = WorkerProfile::query();
        
        foreach ($skills as $skill) {
            $query->whereJsonContains('skills', $skill);
        }
        
        return $query->with('user')->get();
    }

    /**
     * Find profiles by experience level.
     */
    public function findByExperienceLevel(int $minYears, int $maxYears): Collection
    {
        return WorkerProfile::whereBetween('experience', [$minYears, $maxYears])
            ->with('user')
            ->get();
    }

    /**
     * Find profiles by nationality.
     */
    public function findByNationality(string $nationality): Collection
    {
        return WorkerProfile::where('nationality', $nationality)
            ->with('user')
            ->get();
    }

    /**
     * Search profiles by multiple criteria.
     */
    public function search(array $criteria): Collection
    {
        $query = WorkerProfile::query()->with('user');

        if (isset($criteria['skills']) && is_array($criteria['skills'])) {
            foreach ($criteria['skills'] as $skill) {
                $query->whereJsonContains('skills', $skill);
            }
        }

        if (isset($criteria['min_experience'])) {
            $query->where('experience', '>=', $criteria['min_experience']);
        }

        if (isset($criteria['max_experience'])) {
            $query->where('experience', '<=', $criteria['max_experience']);
        }

        if (isset($criteria['nationality'])) {
            $query->where('nationality', $criteria['nationality']);
        }

        if (isset($criteria['education'])) {
            $query->where('education', 'like', '%' . $criteria['education'] . '%');
        }

        return $query->get();
    }

    /**
     * Get profiles with user relationship loaded.
     */
    public function getAllWithUsers(): Collection
    {
        return WorkerProfile::with('user')->get();
    }

    /**
     * Search profiles by multiple criteria with pagination.
     */
    public function searchPaginated(array $criteria, int $perPage = 15): LengthAwarePaginator
    {
        $query = WorkerProfile::query()->with('user');

        // Apply search filter
        if (!empty($criteria['search'])) {
            $searchTerm = $criteria['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->where('nationality', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('education', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('location', 'LIKE', "%{$searchTerm}%");
            });
        }

        // Apply skills filter
        if (isset($criteria['skills']) && is_array($criteria['skills'])) {
            foreach ($criteria['skills'] as $skill) {
                $query->whereJsonContains('skills', $skill);
            }
        }

        // Apply experience filters
        if (isset($criteria['min_experience'])) {
            $query->where('experience', '>=', $criteria['min_experience']);
        }

        if (isset($criteria['max_experience'])) {
            $query->where('experience', '<=', $criteria['max_experience']);
        }

        // Apply nationality filter
        if (isset($criteria['nationality'])) {
            $query->where('nationality', $criteria['nationality']);
        }

        // Apply education filter
        if (isset($criteria['education'])) {
            $query->where('education', 'like', '%' . $criteria['education'] . '%');
        }

        // Apply location filter
        if (isset($criteria['location'])) {
            $query->where('location', 'like', '%' . $criteria['location'] . '%');
        }

        // Apply availability filter
        if (isset($criteria['availability'])) {
            $query->where('availability', $criteria['availability']);
        }

        // Apply sorting
        $sortBy = $criteria['sort_by'] ?? 'created_at';
        $sortDirection = $criteria['sort_direction'] ?? 'desc';
        
        // Validate sort field
        $allowedSortFields = ['created_at', 'updated_at', 'experience', 'nationality'];
        if (!in_array($sortBy, $allowedSortFields)) {
            $sortBy = 'created_at';
        }

        $query->orderBy($sortBy, $sortDirection);

        return $query->paginate($perPage);
    }
}
