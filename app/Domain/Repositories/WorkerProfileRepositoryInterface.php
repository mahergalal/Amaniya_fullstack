<?php

namespace App\Domain\Repositories;

use App\Domain\Entities\WorkerProfile;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Worker Profile Repository Interface
 * 
 * Defines the contract for worker profile data access operations.
 */
interface WorkerProfileRepositoryInterface
{
    /**
     * Find a worker profile by ID.
     */
    public function findById(int $id): ?WorkerProfile;

    /**
     * Find a worker profile by user ID.
     */
    public function findByUserId(int $userId): ?WorkerProfile;

    /**
     * Get all worker profiles.
     */
    public function getAll(): Collection;

    /**
     * Create a new worker profile.
     */
    public function create(array $data): WorkerProfile;

    /**
     * Update a worker profile.
     */
    public function update(WorkerProfile $profile, array $data): WorkerProfile;

    /**
     * Delete a worker profile.
     */
    public function delete(WorkerProfile $profile): bool;

    /**
     * Find profiles by skills.
     */
    public function findBySkills(array $skills): Collection;

    /**
     * Find profiles by experience level.
     */
    public function findByExperienceLevel(int $minYears, int $maxYears): Collection;

    /**
     * Find profiles by nationality.
     */
    public function findByNationality(string $nationality): Collection;

    /**
     * Search profiles by multiple criteria.
     */
    public function search(array $criteria): Collection;

    /**
     * Get profiles with user relationship loaded.
     */
    public function getAllWithUsers(): Collection;

    /**
     * Search profiles by multiple criteria with pagination.
     */
    public function searchPaginated(array $criteria, int $perPage = 15): LengthAwarePaginator;
}
