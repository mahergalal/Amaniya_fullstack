<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Repositories\ApplicationRepositoryInterface;
use App\Domain\Entities\Application;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Application Repository Implementation
 * 
 * Concrete implementation of ApplicationRepositoryInterface using Eloquent ORM.
 */
class ApplicationRepository implements ApplicationRepositoryInterface
{
    /**
     * Find an application by ID.
     */
    public function findById(int $id): ?Application
    {
        return Application::with(['job.company', 'worker', 'workerProfile'])->find($id);
    }

    /**
     * Get all applications.
     */
    public function getAll(): Collection
    {
        return Application::with(['job', 'worker'])->get();
    }

    /**
     * Get paginated applications.
     */
    public function getPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        // Load minimal relationships to avoid performance issues
        $query = Application::with(['job:id,title,company_id', 'worker:id,name,email']);

        // Apply filters
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['job_id'])) {
            $query->where('job_id', $filters['job_id']);
        }

        if (!empty($filters['worker_id'])) {
            $query->where('worker_id', $filters['worker_id']);
        }

        if (!empty($filters['company_id'])) {
            $query->whereHas('job', function ($q) use ($filters) {
                $q->where('company_id', $filters['company_id']);
            });
        }

        if (!empty($filters['applied_from'])) {
            $query->whereDate('created_at', '>=', $filters['applied_from']);
        }

        if (!empty($filters['applied_to'])) {
            $query->whereDate('created_at', '<=', $filters['applied_to']);
        }

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('status', 'like', '%' . $filters['search'] . '%')
                  ->orWhere('cover_letter', 'like', '%' . $filters['search'] . '%');
            });
        }

        // Apply sorting
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortDirection = $filters['sort_direction'] ?? 'desc';
        $query->orderBy($sortBy, $sortDirection);

        return $query->paginate($perPage);
    }

    /**
     * Create a new application.
     */
    public function create(array $data): Application
    {
        $application = Application::create($data);
        // Reload with relationships for notification system
        return $application->load(['job.company.user', 'worker']);
    }

    /**
     * Update an application.
     */
    public function update(Application $application, array $data): Application
    {
        \Log::info('ApplicationRepository::update - Starting', [
            'application_id' => $application->id,
            'current_status' => $application->status,
            'update_data' => $data
        ]);

        $application->update($data);
        
        \Log::info('ApplicationRepository::update - After update', [
            'application_id' => $application->id,
            'new_status' => $application->status,
            'updated_at' => $application->updated_at
        ]);

        $freshApplication = $application->fresh(['job.company', 'worker', 'workerProfile']);
        
        \Log::info('ApplicationRepository::update - Fresh application loaded', [
            'application_id' => $freshApplication->id,
            'final_status' => $freshApplication->status,
            'final_updated_at' => $freshApplication->updated_at
        ]);

        return $freshApplication;
    }

    /**
     * Delete an application.
     */
    public function delete(Application $application): bool
    {
        return $application->delete();
    }

    /**
     * Get applications by job ID.
     */
    public function getByJobId(int $jobId): Collection
    {
        return Application::where('job_id', $jobId)
            ->with(['worker', 'workerProfile', 'job'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get applications by worker ID.
     */
    public function getByWorkerId(int $workerId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Application::where('worker_id', $workerId)
            ->with(['job.company']);

        // Apply filters
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['job_id'])) {
            $query->where('job_id', $filters['job_id']);
        }

        if (!empty($filters['applied_from'])) {
            $query->whereDate('created_at', '>=', $filters['applied_from']);
        }

        if (!empty($filters['applied_to'])) {
            $query->whereDate('created_at', '<=', $filters['applied_to']);
        }

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('status', 'like', '%' . $filters['search'] . '%')
                  ->orWhere('cover_letter', 'like', '%' . $filters['search'] . '%');
            });
        }

        // Apply sorting
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortDirection = $filters['sort_direction'] ?? 'desc';
        $query->orderBy($sortBy, $sortDirection);

        return $query->paginate($perPage);
    }

    /**
     * Get applications by status.
     */
    public function getByStatus(string $status): Collection
    {
        return Application::byStatus($status)
            ->with(['job.company', 'worker'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Check if user has already applied to a job.
     */
    public function hasUserApplied(int $jobId, int $workerId): bool
    {
        return Application::where('job_id', $jobId)
            ->where('worker_id', $workerId)
            ->exists();
    }

    /**
     * Get applications for a company's jobs.
     */
    public function getByCompanyId(int $companyId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Application::whereHas('job', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })
        ->with(['job', 'worker', 'workerProfile']);

        // Apply filters
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['job_id'])) {
            $query->where('job_id', $filters['job_id']);
        }

        if (!empty($filters['worker_id'])) {
            $query->where('worker_id', $filters['worker_id']);
        }

        if (!empty($filters['applied_from'])) {
            $query->whereDate('created_at', '>=', $filters['applied_from']);
        }

        if (!empty($filters['applied_to'])) {
            $query->whereDate('created_at', '<=', $filters['applied_to']);
        }

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('status', 'like', '%' . $filters['search'] . '%')
                  ->orWhere('cover_letter', 'like', '%' . $filters['search'] . '%');
            });
        }

        // Apply sorting
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortDirection = $filters['sort_direction'] ?? 'desc';
        $query->orderBy($sortBy, $sortDirection);

        return $query->paginate($perPage);
    }

    /**
     * Get pending applications.
     */
    public function getPending(): Collection
    {
        return Application::pending()
            ->with(['job.company', 'worker'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get applications under review.
     */
    public function getUnderReview(): Collection
    {
        return Application::underReview()
            ->with(['job.company', 'worker'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Bulk update application statuses.
     */
    public function bulkUpdateStatus(array $applicationIds, string $status): int
    {
        return Application::whereIn('id', $applicationIds)
            ->update(['status' => $status]);
    }

    /**
     * Get accepted applications.
     */
    public function getAccepted(): Collection
    {
        return Application::accepted()
            ->with(['job.company', 'worker'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get rejected applications.
     */
    public function getRejected(): Collection
    {
        return Application::rejected()
            ->with(['job.company', 'worker'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get applications with job and worker relationships loaded.
     */
    public function getAllWithRelations(): Collection
    {
        return Application::with(['job.company', 'worker', 'workerProfile'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get recent applications (created within last N days).
     */
    public function getRecent(int $days = 7): Collection
    {
        return Application::where('created_at', '>=', now()->subDays($days))
            ->with(['job.company', 'worker'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Update application status.
     */
    public function updateStatus(Application $application, string $status): Application
    {
        $application->updateStatus($status);
        return $application->fresh(['job.company', 'worker', 'workerProfile']);
    }
}
