<?php

namespace App\Application\Services;

use App\Application\Interfaces\ApplicationServiceInterface;
use App\Domain\Entities\Application;
use App\Domain\Repositories\ApplicationRepositoryInterface;
use App\Application\DTOs\CreateApplicationDTO;
use App\Application\DTOs\UpdateApplicationStatusDTO;
use App\Application\Services\JobMatchScoreService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Application Service
 * 
 * Handles job application business logic and coordinates between controllers and repositories.
 * Implements the ApplicationServiceInterface contract.
 */
class ApplicationService implements ApplicationServiceInterface
{
    public function __construct(
        private readonly ApplicationRepositoryInterface $applicationRepository,
        private readonly JobMatchScoreService $jobMatchScoreService
    ) {}

    /**
     * Submit a job application.
     */
    public function submitApplication(CreateApplicationDTO $dto): Application
    {
        try {
            DB::beginTransaction();
            
            // Check if user has already applied to this job
            if ($this->hasUserAppliedToJob($dto->jobId, $dto->workerId)) {
                throw new \Exception('User has already applied to this job');
            }
            
            $application = $this->applicationRepository->create($dto->toArray());
            
            DB::commit();
            
            Log::info('Application submitted successfully', [
                'application_id' => $application->id,
                'job_id' => $application->job_id,
                'worker_id' => $application->worker_id
            ]);
            
            // Calculate and save match score automatically (in background to not block response)
            $this->calculateMatchScoreAsync($application);
            
            return $application;
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to submit application', [
                'error' => $e->getMessage(),
                'dto' => $dto->toArray()
            ]);
            
            throw $e;
        }
    }

    /**
     * Update application status.
     */
    public function updateApplicationStatus(int $applicationId, UpdateApplicationStatusDTO $dto): Application
    {
        Log::info('ApplicationService::updateApplicationStatus - Starting', [
            'application_id' => $applicationId,
            'dto_data' => $dto->toArray()
        ]);

        $application = $this->getApplicationById($applicationId);
        
        if (!$application) {
            throw new \Exception("Application with ID {$applicationId} not found");
        }

        Log::info('ApplicationService::updateApplicationStatus - Found application', [
            'application_id' => $application->id,
            'current_status' => $application->status,
            'current_updated_at' => $application->updated_at
        ]);

        try {
            DB::beginTransaction();
            
            $updateData = $dto->toArray();
            Log::info('ApplicationService::updateApplicationStatus - About to update', [
                'application_id' => $application->id,
                'update_data' => $updateData
            ]);
            
            $updatedApplication = $this->applicationRepository->update($application, $updateData);
            
            Log::info('ApplicationService::updateApplicationStatus - Repository update completed', [
                'application_id' => $updatedApplication->id,
                'new_status' => $updatedApplication->status,
                'new_updated_at' => $updatedApplication->updated_at
            ]);
            
            DB::commit();
            
            Log::info('Application status updated successfully', [
                'application_id' => $updatedApplication->id,
                'new_status' => $updatedApplication->status,
                'changes' => $dto->toArray()
            ]);
            
            return $updatedApplication;
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to update application status', [
                'application_id' => $applicationId,
                'error' => $e->getMessage(),
                'dto' => $dto->toArray()
            ]);
            
            throw $e;
        }
    }

    /**
     * Get application by ID.
     */
    public function getApplicationById(int $applicationId): ?Application
    {
        try {
            return $this->applicationRepository->findById($applicationId);
        } catch (\Exception $e) {
            Log::error('Failed to get application by ID', [
                'application_id' => $applicationId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Get applications by worker ID.
     */
    public function getApplicationsByWorker(int $workerId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        try {
            return $this->applicationRepository->getByWorkerId($workerId, $filters, $perPage);
        } catch (\Exception $e) {
            Log::error('Failed to get applications by worker', [
                'worker_id' => $workerId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Get applications by job ID.
     */
    public function getApplicationsByJob(int $jobId): Collection
    {
        try {
            return $this->applicationRepository->getByJobId($jobId);
        } catch (\Exception $e) {
            Log::error('Failed to get applications by job', [
                'job_id' => $jobId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Get applications by company ID.
     */
    public function getApplicationsByCompany(int $companyId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        try {
            return $this->applicationRepository->getByCompanyId($companyId, $filters, $perPage);
        } catch (\Exception $e) {
            Log::error('Failed to get applications by company', [
                'company_id' => $companyId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Get applications with pagination.
     */
    public function getApplicationsPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        try {
            return $this->applicationRepository->getPaginated($filters, $perPage);
        } catch (\Exception $e) {
            Log::error('Failed to get paginated applications', [
                'error' => $e->getMessage(),
                'filters' => $filters,
                'per_page' => $perPage
            ]);
            
            throw $e;
        }
    }

    /**
     * Delete an application.
     */
    public function deleteApplication(int $applicationId): bool
    {
        $application = $this->getApplicationById($applicationId);
        
        if (!$application) {
            throw new \Exception("Application with ID {$applicationId} not found");
        }

        try {
            DB::beginTransaction();
            
            $result = $this->applicationRepository->delete($application);
            
            DB::commit();
            
            Log::info('Application deleted successfully', [
                'application_id' => $applicationId,
                'job_id' => $application->job_id,
                'worker_id' => $application->worker_id
            ]);
            
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to delete application', [
                'application_id' => $applicationId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Check if user has already applied to job.
     */
    public function hasUserAppliedToJob(int $jobId, int $workerId): bool
    {
        try {
            return $this->applicationRepository->hasUserApplied($jobId, $workerId);
        } catch (\Exception $e) {
            Log::error('Failed to check if user applied to job', [
                'job_id' => $jobId,
                'worker_id' => $workerId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Get application statistics for a company.
     */
    public function getCompanyApplicationStats(int $companyId): array
    {
        try {
            // Get all applications for the company (without pagination for stats)
            $applications = $this->applicationRepository->getByCompanyId($companyId, [], 1000);
            
            return [
                'total_applications' => $applications->total(),
                'pending_applications' => $applications->where('status', 'applied')->count(),
                'under_review' => $applications->where('status', 'under_review')->count(),
                'accepted_applications' => $applications->where('status', 'accepted')->count(),
                'rejected_applications' => $applications->where('status', 'rejected')->count(),
                'withdrawn_applications' => $applications->where('status', 'withdrawn')->count(),
                'applications_by_job' => $applications->groupBy('job_id')->map->count(),
                'applications_by_status' => $applications->groupBy('status')->map->count(),
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get company application statistics', [
                'company_id' => $companyId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Get application statistics for a worker.
     */
    public function getWorkerApplicationStats(int $workerId): array
    {
        try {
            // Get all applications for the worker (without pagination for stats)
            $applications = $this->applicationRepository->getByWorkerId($workerId, [], 1000);
            
            // Get worker profile ID
            $workerProfile = \App\Domain\Entities\WorkerProfile::where('user_id', $workerId)->first();
            $profileId = $workerProfile?->id;
            
            // Get unique profile views (unique companies that viewed the profile)
            $uniqueProfileViews = 0;
            if ($profileId) {
                $uniqueProfileViews = \App\Models\ProfileView::where('worker_profile_id', $profileId)
                    ->distinct()
                    ->count('company_id');
            }
            
            // Get employer actions (companies that viewed profile + companies that downloaded CV + companies that contacted)
            // For now, we'll count unique companies that viewed the profile as employer actions
            // This can be expanded later to include CV downloads and contact actions
            $employerActions = $uniqueProfileViews;
            
            return [
                'total' => $applications->total(),
                'total_applications' => $applications->total(),
                'pending_applications' => $applications->where('status', 'applied')->count(),
                'under_review' => $applications->where('status', 'under_review')->count(),
                'accepted_applications' => $applications->where('status', 'accepted')->count(),
                'rejected_applications' => $applications->where('status', 'rejected')->count(),
                'withdrawn_applications' => $applications->where('status', 'withdrawn')->count(),
                'applications_by_status' => $applications->groupBy('status')->map->count(),
                'recent_applications' => $applications->sortByDesc('created_at')->take(5)->values(),
                // Dashboard statistics
                'search_appearances' => $uniqueProfileViews, // Unique companies that viewed the profile
                'employer_actions' => $employerActions, // Total employer actions (views for now)
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get worker application statistics', [
                'worker_id' => $workerId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Bulk update application statuses.
     */
    public function bulkUpdateStatus(array $applicationIds, string $status): int
    {
        try {
            DB::beginTransaction();
            
            $updatedCount = $this->applicationRepository->bulkUpdateStatus($applicationIds, $status);
            
            DB::commit();
            
            Log::info('Bulk application status update completed', [
                'application_ids' => $applicationIds,
                'new_status' => $status,
                'updated_count' => $updatedCount
            ]);
            
            return $updatedCount;
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to bulk update application statuses', [
                'application_ids' => $applicationIds,
                'status' => $status,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Calculate match score asynchronously for a new application
     * This runs in the background so it doesn't block the application submission
     */
    private function calculateMatchScoreAsync(Application $application): void
    {
        try {
            // Load required relationships
            $application->load(['job', 'workerProfile']);
            
            if (!$application->job || !$application->workerProfile) {
                Log::warning('Cannot calculate match score - missing relationships', [
                    'application_id' => $application->id,
                    'has_job' => !!$application->job,
                    'has_worker_profile' => !!$application->workerProfile,
                ]);
                return;
            }

            // Calculate and save match score
            // This will save to the database automatically
            $this->jobMatchScoreService->calculateAndSaveMatchScore($application, false);
            
            Log::info('Match score calculated and saved for new application', [
                'application_id' => $application->id,
            ]);
        } catch (\Exception $e) {
            // Don't fail the application submission if match score calculation fails
            Log::error('Failed to calculate match score for new application', [
                'application_id' => $application->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }
}
