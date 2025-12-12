<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Requests\Job\CreateJobRequest;
use App\Http\Requests\Job\UpdateJobRequest;
use App\Http\Requests\Job\DeleteJobRequest;
use App\Http\Resources\JobResource;
use App\Http\Resources\JobCollection;
use App\Http\Resources\SimpleJobCollection;
use App\Http\Traits\HasApiResponse;
use App\Http\Traits\HasPagination;
use App\Http\Traits\HasFiltering;
use App\Application\Interfaces\JobServiceInterface;
use App\Application\DTOs\CreateJobDTO;
use App\Application\DTOs\UpdateJobDTO;
use App\Application\DTOs\JobSearchDTO;
use App\Enums\JobStatus;
use App\Events\NewJobPosted;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;

/**
 * Job Controller
 * 
 * Handles job-related operations including CRUD operations and search.
 * Follows clean architecture by delegating business logic to JobService.
 */
class JobController extends BaseController
{

    public function __construct(
        private readonly JobServiceInterface $jobService
    ) {
        // Middleware is applied in routes/api_v1.php
    }

    /**
     * Display a listing of jobs with optional filtering.
     *
     * @OA\Get(
     *     path="/api/v1/jobs",
     *     tags={"Jobs"},
     *     summary="Get list of jobs",
     *     description="Retrieve paginated list of jobs with optional filtering",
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
     *         description="Items per page",
     *         required=false,
     *         @OA\Schema(type="integer", example=10)
     *     ),
     *     @OA\Parameter(
     *         name="search",
     *         in="query",
     *         description="Search term for job title or description",
     *         required=false,
     *         @OA\Schema(type="string", example="developer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Jobs retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Jobs retrieved successfully"),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Job")),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="total", type="integer", example=50),
     *                 @OA\Property(property="per_page", type="integer", example=10),
     *                 @OA\Property(property="current_page", type="integer", example=1)
     *             )
     *         )
     *     )
     * )
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            // Prepare search parameters with proper naming
            $searchParams = $request->all();
            
            // Support both 'limit' and 'per_page' for backward compatibility
            if ($request->has('limit')) {
                $searchParams['per_page'] = $request->get('limit');
            }
            
            // Support 'sort' parameter as alias for 'sort_direction'
            if ($request->has('sort')) {
                $searchParams['sort_direction'] = $request->get('sort');
            }
            
            $searchDTO = JobSearchDTO::fromArray($searchParams);
            $jobs = $this->jobService->searchJobs($searchDTO);

            return $this->success(
                new JobCollection($jobs->items()),
                'Jobs retrieved successfully',
                200,
                $this->createPaginationMetadata($jobs)
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve jobs', $e->getMessage());
        }
    }

    /**
     * Store a newly created job.
     *
     * @OA\Post(
     *     path="/api/v1/jobs",
     *     tags={"Jobs"},
     *     summary="Create a new job",
     *     description="Create a new job posting (company admin only)",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"title", "description", "requirements", "salary_min", "salary_max", "location", "type"},
     *             @OA\Property(property="title", type="string", example="Senior PHP Developer"),
     *             @OA\Property(property="description", type="string", example="We are looking for an experienced PHP developer..."),
     *             @OA\Property(property="requirements", type="string", example="5+ years of PHP experience, Laravel expertise"),
     *             @OA\Property(property="salary_min", type="integer", example=50000),
     *             @OA\Property(property="salary_max", type="integer", example=80000),
     *             @OA\Property(property="location", type="string", example="New York, NY"),
     *             @OA\Property(property="type", type="string", enum={"full_time", "part_time", "contract", "freelance"}, example="full_time")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Job created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Job created successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/Job")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized - Company admin role required",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthorized")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="The given data was invalid."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     * 
     * @param CreateJobRequest $request
     * @return JsonResponse
     */
    public function store(CreateJobRequest $request): JsonResponse
    {
        try {
            $dto = CreateJobDTO::fromArray($request->validated());
            $job = $this->jobService->createJob($dto);

            // Record job posting usage (only if subscription is required)
            $companyId = $request->input('company_id');
            if ($companyId) {
                $requiresSubscription = \App\Models\SystemSetting::companyJobPostingRequiresSubscription();
                if ($requiresSubscription) {
                    $subscriptionService = app(\App\Application\Services\CompanySubscriptionService::class);
                    $subscriptionService->recordJobPost($companyId);
                }
            }

            // Load relationships for the event
            $job->load(['company', 'user']);

            // Fire NewJobPosted event for matching workers - this will be handled asynchronously
            // The event itself will find matching workers and dispatch to each of them
            if ($job->status === JobStatus::ACTIVE) {
                // Note: We'll fire individual events for each worker in the listener
                Event::dispatch(new NewJobPosted($job, $request->user()));
            }

            return $this->created(
                new JobResource($job),
                'Job created successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to create job', $e->getMessage());
        }
    }

    /**
     * Display the specified job.
     *
     * @OA\Get(
     *     path="/api/v1/jobs/{id}",
     *     tags={"Jobs"},
     *     summary="Get job details",
     *     description="Retrieve detailed information about a specific job",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Job ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Job retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Job retrieved successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/Job")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Job not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Job not found"))
     *     )
     * )
     * 
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        try {
            $job = $this->jobService->getJobById($id);

            if (!$job) {
                return $this->notFound('Job');
            }

            return $this->success(
                new JobResource($job),
                'Job retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve job', $e->getMessage());
        }
    }

    /**
     * Update the specified job.
     *
     * @OA\Put(
     *     path="/api/v1/jobs/{id}",
     *     tags={"Jobs"},
     *     summary="Update job",
     *     description="Update job information (company admin only)",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Job ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="title", type="string", example="Senior PHP Developer"),
     *             @OA\Property(property="description", type="string", example="Updated job description..."),
     *             @OA\Property(property="requirements", type="string", example="5+ years of PHP experience"),
     *             @OA\Property(property="salary_min", type="integer", example=55000),
     *             @OA\Property(property="salary_max", type="integer", example=85000),
     *             @OA\Property(property="location", type="string", example="Remote"),
     *             @OA\Property(property="type", type="string", enum={"full_time", "part_time", "contract", "freelance"}, example="full_time"),
     *             @OA\Property(property="category", type="string", enum={"top_management", "accounts_tax", "banking_financial_services", "construction", "hr_industrial_relations", "it_software", "sales_business_development", "marketing", "healthcare", "education", "engineering", "customer_service"}, example="it_software")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Job updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Job updated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/Job")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthenticated"))
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthorized"))
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Job not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Job not found"))
     *     )
     * )
     * 
     * @param UpdateJobRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(UpdateJobRequest $request, int $id): JsonResponse
    {
        try {
            $dto = UpdateJobDTO::fromArray($request->validated());
            $job = $this->jobService->updateJob($id, $dto);

            if (!$job) {
                return $this->notFound('Job');
            }

            return $this->success(
                new JobResource($job),
                'Job updated successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to update job', $e->getMessage());
        }
    }

    /**
     * Remove the specified job.
     *
     * @OA\Delete(
     *     path="/api/v1/jobs/{id}",
     *     tags={"Jobs"},
     *     summary="Delete job",
     *     description="Delete a job posting (company admin only - own jobs)",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Job ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Job deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Job deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthenticated"))
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized - Can only delete own company's jobs",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthorized"))
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Job not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Job not found"))
     *     )
     * )
     * 
     * @param DeleteJobRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(DeleteJobRequest $request, int $id): JsonResponse
    {
        try {
            $deleted = $this->jobService->deleteJob($id);

            if (!$deleted) {
                return $this->notFound('Job');
            }

            return $this->success(null, 'Job deleted successfully');

        } catch (\Exception $e) {
            return $this->serverError('Failed to delete job', $e->getMessage());
        }
    }

    /**
     * Search jobs with advanced filtering.
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function search(Request $request): JsonResponse
    {
        try {
            $searchDTO = JobSearchDTO::fromArray($request->all());
            $jobs = $this->jobService->searchJobs($searchDTO);

            return $this->success(
                new JobCollection($jobs->items()),
                'Job search completed successfully',
                200,
                $this->createPaginationMetadata($jobs)
            );

        } catch (\Exception $e) {
            return $this->serverError('Job search failed', $e->getMessage());
        }
    }

    /**
     * Get jobs matching the authenticated worker's skills.
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function recommended(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (!$user || !$user->isWorker()) {
                return $this->forbidden('Only workers can get job recommendations');
            }

            $jobs = $this->jobService->getMatchingJobsForWorker($user->id);

            return $this->success(
                JobResource::collection($jobs),
                'Recommended jobs retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to get job recommendations', $e->getMessage());
        }
    }

    /**
     * Get recent jobs (posted within last 7 days).
     * 
     * @return JsonResponse
     */
    public function recent(): JsonResponse
    {
        try {
            $jobs = $this->jobService->getRecentJobs();

            return $this->success(
                JobResource::collection($jobs),
                'Recent jobs retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve recent jobs', $e->getMessage());
        }
    }

    /**
     * Get jobs for the authenticated company with pagination and filtering.
     * 
     * @OA\Get(
     *     path="/api/v1/me/company/jobs",
     *     tags={"Company Jobs"},
     *     summary="Get my company jobs",
     *     description="Retrieve paginated list of jobs posted by the authenticated company with optional filtering",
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
     *         description="Items per page",
     *         required=false,
     *         @OA\Schema(type="integer", example=12)
     *     ),
     *     @OA\Parameter(
     *         name="search",
     *         in="query",
     *         description="Search term for job title or description",
     *         required=false,
     *         @OA\Schema(type="string", example="developer")
     *     ),
     *     @OA\Parameter(
     *         name="type",
     *         in="query",
     *         description="Job type filter",
     *         required=false,
     *         @OA\Schema(type="string", enum={"full_time", "part_time", "contract", "freelance", "internship"})
     *     ),
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="Job status filter",
     *         required=false,
     *         @OA\Schema(type="string", enum={"active", "draft", "paused", "closed"})
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Company jobs retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Company jobs retrieved successfully"),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Job")),
     *             @OA\Property(property="pagination", type="object",
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(property="per_page", type="integer", example=12),
     *                 @OA\Property(property="total", type="integer", example=25),
     *                 @OA\Property(property="last_page", type="integer", example=3)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthenticated"))
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden - Only company users can access",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Only company users can access company jobs"))
     *     )
     * )
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function myCompanyJobs(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            // Check if user is a company user
            if (!$user || (!$user->isCompanyAdmin() && !$user->isHRCompany())) {
                return $this->forbidden('Only company users can access company jobs');
            }

            // Resolve company ID for the authenticated user
            $companyId = $user->company?->id
                ?? $user->company_id
                ?? $user->belongsToCompany?->id;
            if (!$companyId) {
                return $this->notFound('Company not found for this user');
            }

            // Prepare search parameters
            $searchParams = $request->all();
            $searchParams['company_id'] = $companyId; // Force filter by current company
            
            // Support both 'limit' and 'per_page' for backward compatibility
            if ($request->has('limit')) {
                $searchParams['per_page'] = $request->get('limit');
            }
            
            // Support 'sort' parameter as alias for 'sort_direction'
            if ($request->has('sort')) {
                $searchParams['sort_direction'] = $request->get('sort');
            }
            
            $searchDTO = JobSearchDTO::fromArray($searchParams);
            
            // Use cursor-based pagination for better performance
            $result = $this->jobService->searchJobsWithCursor($searchDTO);

            return $this->success(
                new JobCollection($result['data']),
                'Company jobs retrieved successfully',
                200,
                [
                    'next_cursor' => $result['next_cursor'],
                    'has_more' => $result['has_more'],
                    'per_page' => $result['per_page'],
                    'total_returned' => $result['data']->count()
                ]
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve company jobs', $e->getMessage());
        }
    }

    /**
     * Update job status (activate/deactivate/close).
     * 
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'string', JobStatus::getValidationRule()]
        ]);

        try {
            $job = $this->jobService->updateJobStatus($id, $request->status);

            if (!$job) {
                return $this->notFound('Job');
            }

            return $this->success(
                new JobResource($job),
                'Job status updated successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to update job status', $e->getMessage());
        }
    }

    /**
     * Get job statistics.
     * 
     * @param int $id
     * @return JsonResponse
     */
    public function statistics(int $id): JsonResponse
    {
        try {
            $stats = $this->jobService->getJobStats($id);

            if (!$stats) {
                return $this->notFound('Job');
            }

            return $this->success(
                $stats,
                'Job statistics retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve job statistics', $e->getMessage());
        }
    }

    /**
     * Increment view count for a job.
     * 
     * @OA\Post(
     *     path="/api/v1/jobs/{id}/view",
     *     tags={"Jobs"},
     *     summary="Increment job view count",
     *     description="Increment the view count for a specific job when a user views it",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Job ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="View count incremented successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="View count incremented successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Job not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Job not found"))
     *     )
     * )
     * 
     * @param int $id
     * @return JsonResponse
     */
    public function incrementView(int $id): JsonResponse
    {
        try {
            $this->jobService->incrementJobView($id);

            return $this->success(
                null,
                'View count incremented successfully'
            );

        } catch (\Exception $e) {
            if (str_contains($e->getMessage(), 'not found')) {
                return $this->notFound('Job');
            }
            
            return $this->serverError('Failed to increment view count', $e->getMessage());
        }
    }
}
