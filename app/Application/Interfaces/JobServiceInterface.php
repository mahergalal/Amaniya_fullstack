<?php

namespace App\Application\Interfaces;

use App\Domain\Entities\Job;
use App\Application\DTOs\CreateJobDTO;
use App\Application\DTOs\UpdateJobDTO;
use App\Application\DTOs\JobSearchDTO;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Job Service Interface
 * 
 * Defines the contract for job business operations.
 */
interface JobServiceInterface
{
    /**
     * Create a new job posting.
     */
    public function createJob(CreateJobDTO $dto): Job;

    /**
     * Update a job posting.
     */
    public function updateJob(int $jobId, UpdateJobDTO $dto): Job;

    /**
     * Get job by ID.
     */
    public function getJobById(int $jobId): ?Job;

    /**
     * Delete a job.
     */
    public function deleteJob(int $jobId): bool;

    /**
     * Search jobs with pagination.
     */
    public function searchJobs(JobSearchDTO $dto): LengthAwarePaginator;

    /**
     * Get jobs by company ID.
     */
    public function getJobsByCompany(int $companyId): Collection;

    /**
     * Get active jobs.
     */
    public function getActiveJobs(): Collection;

    /**
     * Get recent jobs.
     */
    public function getRecentJobs(int $days = 7): Collection;

    /**
     * Get jobs matching worker skills.
     */
    public function getMatchingJobsForWorker(int $workerId): Collection;

    /**
     * Update job status.
     */
    public function updateJobStatus(int $jobId, string $status): Job;

    /**
     * Get job statistics.
     */
    public function getJobStats(int $jobId): array;

    /**
     * Increment view count for a job.
     */
    public function incrementJobView(int $jobId): void;

    /**
     * Check if user can apply to job.
     */
    public function canUserApplyToJob(int $jobId, int $userId): bool;
}
