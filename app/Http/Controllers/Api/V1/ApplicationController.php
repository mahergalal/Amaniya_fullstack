<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Application\CreateApplicationRequest;
use App\Http\Requests\Application\UpdateApplicationStatusRequest;
use App\Http\Resources\ApplicationResource;
use App\Http\Traits\HasApiResponse;
use App\Http\Traits\HasPagination;
use App\Http\Traits\HasFiltering;
use App\Application\Interfaces\ApplicationServiceInterface;
use App\Application\DTOs\CreateApplicationDTO;
use App\Application\DTOs\UpdateApplicationStatusDTO;
use App\Enums\ApplicationStatus;
use App\Events\NewJobApplication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;

/**
 * Application Controller
 * 
 * Handles job application operations including submission, status updates, and retrieval.
 * Follows clean architecture by delegating business logic to ApplicationService.
 */
class ApplicationController extends Controller
{
    use HasApiResponse, HasPagination, HasFiltering;

    public function __construct(
        private readonly ApplicationServiceInterface $applicationService
    ) {
        // Middleware is applied in routes/api_v1.php
    }

    /**
     * Display a listing of applications.
     * 
     * @OA\Get(
     *     path="/api/v1/applications",
     *     tags={"Applications"},
     *     summary="Get list of applications",
     *     description="Retrieve paginated list of applications based on user role (workers see their own, company admins and HR see their company's applications)",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number",
     *         required=false,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Items per page (1-100)",
     *         required=false,
     *         @OA\Schema(type="integer", example=15)
     *     ),
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="Filter by application status",
     *         required=false,
     *         @OA\Schema(type="string", enum={"applied", "under_review", "accepted", "rejected"}, example="applied")
     *     ),
     *     @OA\Parameter(
     *         name="job_id",
     *         in="query",
     *         description="Filter by job ID",
     *         required=false,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="worker_id",
     *         in="query",
     *         description="Filter by worker ID",
     *         required=false,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="company_id",
     *         in="query",
     *         description="Filter by company ID",
     *         required=false,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="applied_from",
     *         in="query",
     *         description="Filter applications from date (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date", example="2024-01-01")
     *     ),
     *     @OA\Parameter(
     *         name="applied_to",
     *         in="query",
     *         description="Filter applications to date (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date", example="2024-12-31")
     *     ),
     *     @OA\Parameter(
     *         name="search",
     *         in="query",
     *         description="Search in status, cover_letter",
     *         required=false,
     *         @OA\Schema(type="string", example="pending")
     *     ),
     *     @OA\Parameter(
     *         name="sort_by",
     *         in="query",
     *         description="Sort field",
     *         required=false,
     *         @OA\Schema(type="string", enum={"created_at", "updated_at", "status"}, example="created_at")
     *     ),
     *     @OA\Parameter(
     *         name="sort_direction",
     *         in="query",
     *         description="Sort direction",
     *         required=false,
     *         @OA\Schema(type="string", enum={"asc", "desc"}, example="desc")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Applications retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Applications retrieved successfully"),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Application")),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="total", type="integer", example=50),
     *                 @OA\Property(property="per_page", type="integer", example=15),
     *                 @OA\Property(property="current_page", type="integer", example=1)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthenticated"))
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Insufficient permissions",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Insufficient permissions"))
     *     )
     * )
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            // Increase execution time limit for this operation
            set_time_limit(120);
            
            $user = $request->user();
            
            // Get all filter parameters including pagination and sorting
            $filters = $request->only([
                'status', 'job_id', 'worker_id', 'company_id', 'applied_from', 'applied_to',
                'search', 'sort_by', 'sort_direction'
            ]);
            
            // Support both 'limit' and 'per_page' for backward compatibility
            $perPage = $request->get('limit', $request->get('per_page', 15));
            $perPage = min(max(1, $perPage), 100); // Limit to 100 items per page
            
            // Support 'sort' parameter as alias for 'sort_direction'
            if ($request->has('sort')) {
                $filters['sort_direction'] = $request->get('sort');
            }

            // Determine which applications to show based on user role
            if ($user->isWorker()) {
                // Workers see their own applications
                $applications = $this->applicationService->getApplicationsByWorker($user->id, $filters, $perPage);
            } elseif ($user->isCompanyAdmin() && $user->company) {
                // Company admins and HR see applications for their company's jobs
                $applications = $this->applicationService->getApplicationsByCompany($user->company->id, $filters, $perPage);
            } elseif ($user->isSuperAdmin()) {
                // Super admins see all applications with pagination
                $applications = $this->applicationService->getApplicationsPaginated($filters, $perPage);
            } else {
                return $this->forbidden('Unauthorized to view applications');
            }

            return $this->success(
                ApplicationResource::collection($applications),
                'Applications retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve applications', $e->getMessage());
        }
    }

    /**
     * Submit a job application.
     * 
     * @OA\Post(
     *     path="/api/v1/jobs/{job}/apply",
     *     tags={"Applications"},
     *     summary="Apply to a job",
     *     description="Submit a job application for a specific job. Only workers can apply to jobs.",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="job",
     *         in="path",
     *         description="Job ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="cover_letter", type="string", example="I am very interested in this position because...", description="Cover letter (50-2000 characters)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Application submitted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Application submitted successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/Application")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthenticated"))
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Only workers can apply to jobs",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Only workers can apply to jobs"))
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Job not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Job not found"))
     *     ),
     *     @OA\Response(
     *         response=409,
     *         description="Already applied to this job",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="You have already applied to this job"))
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="The cover letter must be at least 50 characters."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     * 
     * @param CreateApplicationRequest $request
     * @param int $jobId
     * @return JsonResponse
     */
    public function store(CreateApplicationRequest $request, int $jobId): JsonResponse
    {
        try {
            $data = $request->validated();
            $data['job_id'] = $jobId;
            $data['worker_id'] = $request->user()->id;

            $dto = CreateApplicationDTO::fromArray($data);
            $application = $this->applicationService->submitApplication($dto);

            // Load relationships for the event
            $application->load(['job.company', 'job.company.user', 'worker']);
            
            // Log for debugging
            \Log::info('Application submitted - preparing notification', [
                'application_id' => $application->id,
                'job_id' => $application->job_id,
                'company_id' => $application->job->company?->id,
                'job_user_id' => $application->job->user_id,
                'company_user_id' => $application->job->company?->user_id
            ]);

            // Get company user to notify (company_admin who owns the company)
            $companyUser = $application->job->company?->user;
            
            // Fire NewJobApplication event for real-time notification
            if ($companyUser) {
                Event::dispatch(new NewJobApplication($application, $companyUser));
                
                \Log::info('NewJobApplication event dispatched', [
                    'application_id' => $application->id,
                    'company_user_id' => $companyUser->id
                ]);
            } else {
                \Log::warning('No company user found for notification', [
                    'application_id' => $application->id,
                    'job_id' => $application->job_id,
                    'company_id' => $application->job->company?->id
                ]);
            }

            return $this->created(
                new ApplicationResource($application),
                'Application submitted successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to submit application', $e->getMessage());
        }
    }

    /**
     * Display the specified application.
     * 
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        try {
            $application = $this->applicationService->getApplicationById($id);

            if (!$application) {
                return $this->notFound('Application');
            }

            // Check if user can view this application
            $user = request()->user();
            if (!$this->canViewApplication($user, $application)) {
                return $this->forbidden('Unauthorized to view this application');
            }

            return $this->success(
                new ApplicationResource($application),
                'Application retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve application', $e->getMessage());
        }
    }

    /**
     * Update the application status.
     * 
     * @param UpdateApplicationStatusRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function updateStatus(UpdateApplicationStatusRequest $request, int $id): JsonResponse
    {
        try {
            // Debug logging
            \Log::info('UpdateApplicationStatus - Request data', [
                'application_id' => $id,
                'request_data' => $request->all(),
                'validated_data' => $request->validated(),
                'user_id' => $request->user()->id
            ]);

            $dto = UpdateApplicationStatusDTO::fromArray($request->validated());
            
            \Log::info('UpdateApplicationStatus - DTO created', [
                'dto_array' => $dto->toArray()
            ]);

            $application = $this->applicationService->updateApplicationStatus($id, $dto);

            if (!$application) {
                return $this->notFound('Application');
            }

            \Log::info('UpdateApplicationStatus - Application updated', [
                'application_id' => $application->id,
                'new_status' => $application->status,
                'updated_at' => $application->updated_at
            ]);

            return $this->success(
                new ApplicationResource($application),
                'Application status updated successfully'
            );

        } catch (\Exception $e) {
            \Log::error('UpdateApplicationStatus - Error', [
                'application_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->serverError('Failed to update application status', $e->getMessage());
        }
    }

    /**
     * Remove the specified application (withdraw).
     * 
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $application = $this->applicationService->getApplicationById($id);

            if (!$application) {
                return $this->notFound('Application');
            }

            // Check if user can withdraw this application
            $user = request()->user();
            if (!$this->canWithdrawApplication($user, $application)) {
                return $this->forbidden('Cannot withdraw this application');
            }

            $deleted = $this->applicationService->deleteApplication($id);

            if (!$deleted) {
                return $this->serverError('Failed to withdraw application');
            }

            return $this->noContent('Application withdrawn successfully');

        } catch (\Exception $e) {
            return $this->serverError('Failed to withdraw application', $e->getMessage());
        }
    }

    /**
     * Get applications by job ID.
     * 
     * @OA\Get(
     *     path="/api/v1/applications/job/{jobId}",
     *     tags={"Applications"},
     *     summary="Get applications for a specific job",
     *     description="Retrieve all applications for a specific job. Only company admins, HR, and super admins can access this endpoint.",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="jobId",
     *         in="path",
     *         description="Job ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Job applications retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="applications", type="array", @OA\Items(ref="#/components/schemas/Application")),
     *                 @OA\Property(property="job_id", type="integer", example=1),
     *                 @OA\Property(property="count", type="integer", example=5)
     *             ),
     *             @OA\Property(property="message", type="string", example="Job applications retrieved successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="errors", type="array", @OA\Items(ref="#/components/schemas/response.Error")),
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized to view job applications",
     *         @OA\JsonContent(
     *             @OA\Property(property="errors", type="array", @OA\Items(ref="#/components/schemas/response.Error")),
     *             @OA\Property(property="message", type="string", example="Unauthorized to view job applications")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Job not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="errors", type="array", @OA\Items(ref="#/components/schemas/response.Error")),
     *             @OA\Property(property="message", type="string", example="Job not found")
     *         )
     *     )
     * )
     * 
     * @param int $jobId
     * @return JsonResponse
     */
    public function byJob(int $jobId): JsonResponse
    {
        try {
            $user = request()->user();

            // Only company admins, HR, and super admins can view job applications
            if (!$user->isCompanyRole() && !$user->isSuperAdmin()) {
                return $this->forbidden('Unauthorized to view job applications');
            }

            // Check subscription for company users (super admins bypass)
            if ($user->isCompanyRole() && $user->company && !$user->isSuperAdmin()) {
                $subscriptionService = app(\App\Application\Services\CompanySubscriptionService::class);
                if (!$subscriptionService->canCompanyViewApplications($user->company->id)) {
                    return $this->forbidden('You need an active subscription to view job applications. Please subscribe to access this feature.');
                }
            }

            $applications = $this->applicationService->getApplicationsByJob($jobId);

            $data = [
                'applications' => ApplicationResource::collection($applications),
                'job_id' => $jobId,
                'count' => $applications->count(),
            ];

            return $this->success($data, 'Job applications retrieved successfully');

        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve job applications', $e->getMessage());
        }
    }

    /**
     * Get application statistics for the authenticated user.
     * 
     * @OA\Get(
     *     path="/api/v1/applications/me/statistics",
     *     tags={"Applications"},
     *     summary="Get application statistics",
     *     description="Retrieve application statistics for the authenticated user (workers see their own stats, company admins and HR see their company's stats)",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Application statistics retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Application statistics retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="total_applications", type="integer", example=25),
     *                 @OA\Property(property="pending_applications", type="integer", example=5),
     *                 @OA\Property(property="accepted_applications", type="integer", example=3),
     *                 @OA\Property(property="rejected_applications", type="integer", example=2),
     *                 @OA\Property(property="success_rate", type="number", format="float", example=0.6)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthenticated"))
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="No statistics available for this user type",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="No statistics available for this user type"))
     *     )
     * )
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function statistics(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if ($user->isWorker()) {
                $stats = $this->applicationService->getWorkerApplicationStats($user->id);
            } elseif ($user->isCompanyAdmin() && $user->company) {
                $stats = $this->applicationService->getCompanyApplicationStats($user->company->id);
            } else {
                return $this->forbidden('No statistics available for this user type');
            }

            return $this->success($stats, 'Application statistics retrieved successfully');

        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve application statistics', $e->getMessage());
        }
    }

    /**
     * Bulk update application statuses.
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function bulkUpdateStatus(Request $request): JsonResponse
    {
        $request->validate([
            'application_ids' => 'required|array|min:1',
            'application_ids.*' => 'integer|exists:applications,id',
            'status' => ['required', 'string', ApplicationStatus::getValidationRule()],
        ]);

        try {
            $user = $request->user();

            // Only company admins, HR company, and super admins can bulk update
            if (!$user->isCompanyRole() && !$user->isSuperAdmin()) {
                return $this->forbidden('Unauthorized to bulk update applications');
            }

            $updatedCount = $this->applicationService->bulkUpdateStatus(
                $request->application_ids,
                $request->status
            );

            $data = [
                'updated_count' => $updatedCount,
                'new_status' => $request->status,
            ];

            return $this->success($data, 'Applications updated successfully');

        } catch (\Exception $e) {
            return $this->serverError('Failed to bulk update applications', $e->getMessage());
        }
    }

    /**
     * Check if user can view the application.
     */
    private function canViewApplication($user, $application): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->id === $application->worker_id) {
            return true;
        }

        if ($user->isCompanyRole() && $user->company && 
            $application->job && $application->job->company_id === $user->company->id) {
            return true;
        }

        return false;
    }

    /**
     * Check if user can withdraw the application.
     */
    private function canWithdrawApplication($user, $application): bool
    {
        return $user->id === $application->worker_id && 
               in_array($application->status, [ApplicationStatus::APPLIED, ApplicationStatus::UNDER_REVIEW]);
    }

    /**
     * Get the authenticated user's applications.
     *
     * @OA\Get(
     *     path="/api/v1/me/applications",
     *     tags={"User Profile"},
     *     summary="Get my applications",
     *     description="Retrieve the authenticated user's job applications",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="Filter by application status",
     *         required=false,
     *         @OA\Schema(type="string", enum={"applied", "under_review", "accepted", "rejected"}, example="applied")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Items per page (1-100)",
     *         required=false,
     *         @OA\Schema(type="integer", example=15)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Applications retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Applications retrieved successfully"),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Application"))
     *         )
     *     )
     * )
     */
    public function myApplications(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            
            // Get filter parameters
            $filters = $request->only(['status', 'job_id', 'applied_from', 'applied_to', 'sort_by', 'sort_direction']);
            $perPage = $request->get('per_page', 15);
            $perPage = min(max(1, $perPage), 100);

            // Get user's applications based on role
            if ($user->isWorker()) {
                $applications = $this->applicationService->getApplicationsByWorker($user->id, $filters, $perPage);
            } elseif ($user->isCompanyAdmin() && $user->company) {
                // Check subscription for company admins
                $subscriptionService = app(\App\Application\Services\CompanySubscriptionService::class);
                if (!$subscriptionService->canCompanyViewApplications($user->company->id)) {
                    return $this->forbidden('You need an active subscription to view job applications. Please subscribe to access this feature.');
                }
                $applications = $this->applicationService->getApplicationsByCompany($user->company->id, $filters, $perPage);
            } else {
                return $this->forbidden('Unauthorized to view applications');
            }

            return $this->success(
                ApplicationResource::collection($applications),
                'Applications retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve applications', $e->getMessage());
        }
    }
}
