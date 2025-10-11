<?php

namespace App\Domain\Repositories;

use App\Domain\Entities\Job;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Job Repository Interface
 * 
 * Defines the contract for job data access operations.
 */
interface JobRepositoryInterface
{
    /**
     * Find a job by ID.
     */
    public function findById(int $id): ?Job;

    /**
     * Get all jobs.
     */
    public function getAll(): Collection;

    /**
     * Get paginated jobs.
     */
    public function getPaginated(int $perPage = 15): LengthAwarePaginator;

    /**
     * Get paginated jobs with filters.
     */
    public function getPaginatedJobs(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Create a new job.
     */
    public function create(array $data): Job;

    /**
     * Update a job.
     */
    public function update(Job $job, array $data): Job;

    /**
     * Delete a job.
     */
    public function delete(Job $job): bool;

    /**
     * Get active jobs.
     */
    public function getActive(): Collection;

    /**
     * Get jobs by company ID.
     */
    public function getByCompanyId(int $companyId): Collection;

    /**
     * Find jobs by type.
     */
    public function findByType(string $type): Collection;

    /**
     * Find jobs by location.
     */
    public function findByLocation(string $location): Collection;

    /**
     * Find jobs by salary range.
     */
    public function findBySalaryRange(?float $minSalary = null, ?float $maxSalary = null): Collection;

    /**
     * Search jobs by multiple criteria with pagination.
     */
    public function search(array $criteria, int $perPage = 15): LengthAwarePaginator;

    /**
     * Get jobs with company and applications count.
     */
    public function getAllWithRelations(): Collection;

    /**
     * Get recent jobs (created within last N days).
     */
    public function getRecent(int $days = 7): Collection;

    /**
     * Get jobs that match worker skills.
     */
    public function getMatchingJobs(array $skills): Collection;
}
