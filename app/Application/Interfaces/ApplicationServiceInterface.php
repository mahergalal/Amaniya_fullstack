<?php

namespace App\Application\Interfaces;

use App\Domain\Entities\Application;
use App\Application\DTOs\CreateApplicationDTO;
use App\Application\DTOs\UpdateApplicationStatusDTO;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Application Service Interface
 * 
 * Defines the contract for job application business operations.
 */
interface ApplicationServiceInterface
{
    /**
     * Submit a job application.
     */
    public function submitApplication(CreateApplicationDTO $dto): Application;

    /**
     * Update application status.
     */
    public function updateApplicationStatus(int $applicationId, UpdateApplicationStatusDTO $dto): Application;

    /**
     * Get application by ID.
     */
    public function getApplicationById(int $applicationId): ?Application;

    /**
     * Get applications by worker ID.
     */
    public function getApplicationsByWorker(int $workerId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Get applications by job ID.
     */
    public function getApplicationsByJob(int $jobId): Collection;

    /**
     * Get applications by company ID.
     */
    public function getApplicationsByCompany(int $companyId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Get applications with pagination.
     */
    public function getApplicationsPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Delete an application.
     */
    public function deleteApplication(int $applicationId): bool;

    /**
     * Check if user has already applied to job.
     */
    public function hasUserAppliedToJob(int $jobId, int $workerId): bool;

    /**
     * Get application statistics for a company.
     */
    public function getCompanyApplicationStats(int $companyId): array;

    /**
     * Get application statistics for a worker.
     */
    public function getWorkerApplicationStats(int $workerId): array;

    /**
     * Bulk update application statuses.
     */
    public function bulkUpdateStatus(array $applicationIds, string $status): int;
}
