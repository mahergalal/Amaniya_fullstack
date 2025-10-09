<?php

namespace App\Domain\Repositories;

use App\Domain\Entities\Application;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Application Repository Interface
 * 
 * Defines the contract for job application data access operations.
 */
interface ApplicationRepositoryInterface
{
    /**
     * Find an application by ID.
     */
    public function findById(int $id): ?Application;

    /**
     * Get all applications.
     */
    public function getAll(): Collection;

    /**
     * Get paginated applications.
     */
    public function getPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Create a new application.
     */
    public function create(array $data): Application;

    /**
     * Update an application.
     */
    public function update(Application $application, array $data): Application;

    /**
     * Delete an application.
     */
    public function delete(Application $application): bool;

    /**
     * Get applications by job ID.
     */
    public function getByJobId(int $jobId): Collection;

    /**
     * Get applications by worker ID.
     */
    public function getByWorkerId(int $workerId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Get applications by status.
     */
    public function getByStatus(string $status): Collection;

    /**
     * Check if user has already applied to a job.
     */
    public function hasUserApplied(int $jobId, int $workerId): bool;

    /**
     * Get applications for a company's jobs.
     */
    public function getByCompanyId(int $companyId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Get pending applications.
     */
    public function getPending(): Collection;

    /**
     * Get applications under review.
     */
    public function getUnderReview(): Collection;

    /**
     * Get accepted applications.
     */
    public function getAccepted(): Collection;

    /**
     * Get rejected applications.
     */
    public function getRejected(): Collection;

    /**
     * Get applications with job and worker relationships loaded.
     */
    public function getAllWithRelations(): Collection;

    /**
     * Get recent applications (created within last N days).
     */
    public function getRecent(int $days = 7): Collection;

    /**
     * Update application status.
     */
    public function updateStatus(Application $application, string $status): Application;

    /**
     * Bulk update application statuses.
     */
    public function bulkUpdateStatus(array $applicationIds, string $status): int;
}
