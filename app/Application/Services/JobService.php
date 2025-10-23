<?php

namespace App\Application\Services;

use App\Application\Interfaces\JobServiceInterface;
use App\Domain\Entities\Job;
use App\Domain\Repositories\JobRepositoryInterface;
use App\Application\DTOs\CreateJobDTO;
use App\Application\DTOs\UpdateJobDTO;
use App\Application\DTOs\JobSearchDTO;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Job Service
 * 
 * Handles job business logic and coordinates between controllers and repositories.
 * Implements the JobServiceInterface contract.
 */
class JobService implements JobServiceInterface
{
    public function __construct(
        private readonly JobRepositoryInterface $jobRepository
    ) {}

    /**
     * Create a new job posting.
     */
    public function createJob(CreateJobDTO $dto): Job
    {
        try {
            DB::beginTransaction();
            
            $job = $this->jobRepository->create($dto->toArray());
            
            DB::commit();
            
            Log::info('Job created successfully', [
                'job_id' => $job->id,
                'title' => $job->title,
                'company_id' => $job->company_id
            ]);
            
            return $job;
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to create job', [
                'error' => $e->getMessage(),
                'dto' => $dto->toArray()
            ]);
            
            throw $e;
        }
    }

    /**
     * Update a job posting.
     */
    public function updateJob(int $jobId, UpdateJobDTO $dto): Job
    {
        $job = $this->getJobById($jobId);
        
        if (!$job) {
            throw new \Exception("Job with ID {$jobId} not found");
        }

        try {
            DB::beginTransaction();
            
            $updatedJob = $this->jobRepository->update($job, $dto->toArray());
            
            DB::commit();
            
            Log::info('Job updated successfully', [
                'job_id' => $updatedJob->id,
                'changes' => $dto->toArray()
            ]);
            
            return $updatedJob;
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to update job', [
                'job_id' => $jobId,
                'error' => $e->getMessage(),
                'dto' => $dto->toArray()
            ]);
            
            throw $e;
        }
    }

    /**
     * Get job by ID.
     */
    public function getJobById(int $jobId): ?Job
    {
        return $this->jobRepository->findById($jobId);
    }

    /**
     * Delete a job.
     */
    public function deleteJob(int $jobId): bool
    {
        $job = $this->getJobById($jobId);
        
        if (!$job) {
            throw new \Exception("Job with ID {$jobId} not found");
        }

        try {
            DB::beginTransaction();
            
            $result = $this->jobRepository->delete($job);
            
            DB::commit();
            
            Log::info('Job deleted successfully', [
                'job_id' => $jobId,
                'title' => $job->title
            ]);
            
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to delete job', [
                'job_id' => $jobId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Search jobs with pagination.
     */
    public function searchJobs(JobSearchDTO $dto): LengthAwarePaginator
    {
        try {
            $criteria = $dto->toArray();
            $criteria['per_page'] = $dto->perPage;
            $criteria['page'] = $dto->page;
            
            return $this->jobRepository->search($criteria, $dto->perPage);
        } catch (\Exception $e) {
            Log::error('Failed to search jobs', [
                'error' => $e->getMessage(),
                'criteria' => $dto->toArray()
            ]);
            
            throw $e;
        }
    }

    /**
     * Search jobs with cursor-based pagination for better performance.
     */
    public function searchJobsWithCursor(JobSearchDTO $dto): array
    {
        try {
            $criteria = $dto->toArray();
            
            return $this->jobRepository->searchWithCursor($criteria, $dto->perPage, $dto->cursor);
        } catch (\Exception $e) {
            Log::error('Failed to search jobs with cursor', [
                'error' => $e->getMessage(),
                'criteria' => $dto->toArray()
            ]);
            
            throw $e;
        }
    }

    /**
     * Get jobs by company ID.
     */
    public function getJobsByCompany(int $companyId): Collection
    {
        try {
            return $this->jobRepository->getByCompanyId($companyId);
        } catch (\Exception $e) {
            Log::error('Failed to get jobs by company', [
                'company_id' => $companyId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Get active jobs.
     */
    public function getActiveJobs(): Collection
    {
        try {
            return $this->jobRepository->getActive();
        } catch (\Exception $e) {
            Log::error('Failed to get active jobs', [
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Get recent jobs.
     */
    public function getRecentJobs(int $days = 7): Collection
    {
        try {
            return $this->jobRepository->getRecent($days);
        } catch (\Exception $e) {
            Log::error('Failed to get recent jobs', [
                'days' => $days,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Get jobs matching worker skills.
     */
    public function getMatchingJobsForWorker(int $workerId): Collection
    {
        try {
            // This would need to be implemented based on your worker profile structure
            // For now, we'll return active jobs as a fallback
            // TODO: Implement skill matching logic
            return $this->jobRepository->getActive();
        } catch (\Exception $e) {
            Log::error('Failed to get matching jobs for worker', [
                'worker_id' => $workerId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Update job status.
     */
    public function updateJobStatus(int $jobId, string $status): Job
    {
        $dto = UpdateJobDTO::fromArray(['status' => $status]);
        return $this->updateJob($jobId, $dto);
    }

    /**
     * Get job statistics.
     */
    public function getJobStats(int $jobId): array
    {
        $job = $this->getJobById($jobId);
        
        if (!$job) {
            throw new \Exception("Job with ID {$jobId} not found");
        }

        try {
            return [
                'total_applications' => $job->applications()->count(),
                'pending_applications' => $job->applications()->where('status', 'applied')->count(),
                'under_review' => $job->applications()->where('status', 'under_review')->count(),
                'accepted_applications' => $job->applications()->where('status', 'accepted')->count(),
                'rejected_applications' => $job->applications()->where('status', 'rejected')->count(),
                'created_at' => $job->created_at,
                'updated_at' => $job->updated_at,
                'status' => $job->status,
                'is_accepting_applications' => $job->isAcceptingApplications(),
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get job statistics', [
                'job_id' => $jobId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Increment view count for a job.
     */
    public function incrementJobView(int $jobId): void
    {
        $job = $this->getJobById($jobId);
        
        if (!$job) {
            throw new \Exception("Job with ID {$jobId} not found");
        }

        $job->incrementViewCount();
    }

    /**
     * Check if user can apply to job.
     */
    public function canUserApplyToJob(int $jobId, int $userId): bool
    {
        $job = $this->getJobById($jobId);
        
        if (!$job) {
            return false;
        }

        // Check if job is accepting applications
        if (!$job->isAcceptingApplications()) {
            return false;
        }

        // Check if user has already applied
        if ($job->hasUserApplied($userId)) {
            return false;
        }

        return true;
    }
}
