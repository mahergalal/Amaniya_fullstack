<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\WorkerProfile\CreateWorkerProfileRequest;
use App\Http\Requests\WorkerProfile\UpdateWorkerProfileRequest;
use App\Http\Requests\WorkerProfile\UpdatePersonalInformationRequest;
use App\Http\Requests\WorkerProfile\UpdateEducationRequest;
use App\Http\Requests\WorkerProfile\UpdateWorkExperienceRequest;
use App\Http\Requests\WorkerProfile\UpdateJobPreferencesRequest;
use App\Http\Requests\WorkerProfile\UpdateProfileSummaryRequest;
use App\Http\Resources\WorkerProfileResource;
use App\Http\Resources\JobResource;
use App\Http\Traits\HasApiResponse;
use App\Http\Traits\HasPagination;
use App\Http\Traits\HasFiltering;
use App\Application\Interfaces\WorkerProfileServiceInterface;
use App\Application\DTOs\CreateWorkerProfileDTO;
use App\Application\DTOs\UpdateWorkerProfileDTO;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Worker Profile Controller V1
 * 
 * Handles worker profile operations including CRUD and skill management.
 * Follows clean architecture by delegating business logic to WorkerProfileService.
 */
class WorkerProfileController extends Controller
{
    use HasApiResponse, HasPagination, HasFiltering;

    public function __construct(
        private readonly WorkerProfileServiceInterface $workerProfileService
    ) {
        // Middleware is applied in routes/api_v1.php
    }

    /**
     * Display a listing of worker profiles (for search/discovery).
     *
     * @OA\Get(
     *     path="/api/v1/worker-profiles",
     *     tags={"Worker Profiles"},
     *     summary="Get list of worker profiles",
     *     description="Retrieve worker profiles with optional filtering for company search and discovery",
     *     @OA\Parameter(
     *         name="skills",
     *         in="query",
     *         description="Filter by skills (comma-separated)",
     *         required=false,
     *         @OA\Schema(type="string", example="PHP,Laravel,JavaScript")
     *     ),
     *     @OA\Parameter(
     *         name="nationality",
     *         in="query",
     *         description="Filter by nationality",
     *         required=false,
     *         @OA\Schema(type="string", example="American")
     *     ),
     *     @OA\Parameter(
     *         name="min_experience",
     *         in="query",
     *         description="Minimum years of experience",
     *         required=false,
     *         @OA\Schema(type="integer", example=2)
     *     ),
     *     @OA\Parameter(
     *         name="max_experience",
     *         in="query",
     *         description="Maximum years of experience",
     *         required=false,
     *         @OA\Schema(type="integer", example=10)
     *     ),
     *     @OA\Parameter(
     *         name="education",
     *         in="query",
     *         description="Filter by education level",
     *         required=false,
     *         @OA\Schema(type="string", example="Bachelor's Degree")
     *     ),
     *     @OA\Parameter(
     *         name="worker_type",
     *         in="query",
     *         description="Filter by worker type",
     *         required=false,
     *         @OA\Schema(type="string", enum={"employee", "contractor", "freelancer", "consultant", "intern", "student"}, example="employee")
     *     ),
     *     @OA\Parameter(
     *         name="location",
     *         in="query",
     *         description="Filter by location (country, residence, etc.)",
     *         required=false,
     *         @OA\Schema(type="string", example="United States")
     *     ),
     *     @OA\Parameter(
     *         name="profession",
     *         in="query",
     *         description="Filter by profession or specialization",
     *         required=false,
     *         @OA\Schema(type="string", example="Software Developer")
     *     ),
     *     @OA\Parameter(
     *         name="category",
     *         in="query",
     *         description="Filter by job category",
     *         required=false,
     *         @OA\Schema(type="string", example="Technology")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Worker profiles retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Worker profiles retrieved successfully"),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/WorkerProfile")),
     *             @OA\Property(property="count", type="integer", example=25)
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Failed to retrieve worker profiles"),
     *             @OA\Property(property="error", type="string")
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
            // Get all filter parameters including pagination and sorting
            $criteria = $request->only([
                'id', 'skills', 'nationality', 'min_experience', 'max_experience', 'education',
                'location', 'profession', 'worker_type', 'category', 'availability', 'search', 'sort_by', 'sort_direction',
                'profession_type', 'exclude_profession_types', 'exclude_work_types', 'exclude_categories', 'boolean_search'
            ]);
            
            // Handle nationality as array if multiple values are sent
            // Laravel automatically converts multiple query params with same name to array
            if ($request->has('nationality')) {
                $criteria['nationality'] = $request->input('nationality');
            }
            
            // Clean and validate criteria
            $criteria = array_filter($criteria, function($value) {
                return $value !== null && $value !== '';
            });
            
            // Support both 'limit' and 'per_page' for backward compatibility
            $perPage = $request->get('limit', $request->get('per_page', 15));
            $perPage = min(max(1, $perPage), 100); // Limit to 100 items per page
            
            // Support 'sort' parameter as alias for 'sort_direction'
            if ($request->has('sort')) {
                $criteria['sort_direction'] = $request->get('sort');
            }
            
            // Log search criteria for debugging
            \Log::info('Worker profile search', [
                'criteria' => $criteria,
                'per_page' => $perPage,
                'raw_request' => $request->all()
            ]);
            
            $profiles = $this->workerProfileService->searchProfiles($criteria, $perPage);

            return \App\Http\Responses\ApiResponse::paginated(
                $profiles,
                WorkerProfileResource::collection($profiles),
                'Worker profiles retrieved successfully'
            );

        } catch (\Exception $e) {
            \Log::error('Worker profile search error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'criteria' => $criteria ?? [],
                'request_params' => $request->all()
            ]);
            
            // Return more specific error information for debugging
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve worker profiles',
                'error' => $e->getMessage(),
                'debug' => [
                    'criteria' => $criteria ?? [],
                    'per_page' => $perPage ?? null
                ]
            ], 500);
        }
    }

    /**
     * Get unique values for search dropdowns.
     *
     * @OA\Get(
     *     path="/api/v1/worker-profiles/search-options",
     *     tags={"Worker Profiles"},
     *     summary="Get search dropdown options",
     *     description="Retrieve unique values for nationality, location, and profession dropdowns",
     *     @OA\Response(
     *         response=200,
     *         description="Search options retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Search options retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="nationalities", type="array", @OA\Items(type="string")),
     *                 @OA\Property(property="locations", type="array", @OA\Items(type="string")),
     *                 @OA\Property(property="professions", type="array", @OA\Items(type="string"))
     *             )
     *         )
     *     )
     * )
     *
     * @return JsonResponse
     */
    public function getSearchOptions(): JsonResponse
    {
        try {
            // Get countries from enum (for both nationality and location)
            $countries = \App\Enums\Country::getOptions();
            $enumNationalities = array_column($countries, 'label');
            $enumLocations = array_column($countries, 'label');

            // Get actual countries from worker profiles only
            $actualCountries = \DB::table('worker_profiles')
                ->select('country_of_residence')
                ->whereNotNull('country_of_residence')
                ->where('country_of_residence', '!=', '')
                ->pluck('country_of_residence')
                ->unique()
                ->filter()
                ->values()
                ->toArray();

            \Log::info('Search options data', [
                'enum_locations_count' => count($enumLocations),
                'actual_countries_count' => count($actualCountries),
                'actual_countries' => $actualCountries
            ]);

            // Get actual nationalities from worker profiles
            $actualNationalities = \DB::table('worker_profiles')
                ->select('nationality')
                ->whereNotNull('nationality')
                ->where('nationality', '!=', '')
                ->pluck('nationality')
                ->unique()
                ->filter()
                ->values()
                ->toArray();

            // Combine enum values with actual database values
            $nationalities = array_unique(array_merge($enumNationalities, $actualNationalities));
            $locations = array_unique(array_merge($enumLocations, $actualCountries));
            
            // Sort alphabetically
            sort($nationalities);
            sort($locations);

            // Get professions from enums (combined and sorted)
            $skilledProfessionals = \App\Enums\SkilledProfessional::getOptions();
            $unskilledWorkers = \App\Enums\UnskilledWorker::getOptions();
            $professionOptions = array_merge($skilledProfessionals, $unskilledWorkers);
            
            // Sort alphabetically by label
            usort($professionOptions, function($a, $b) {
                return strcmp($a['label'], $b['label']);
            });
            
            $professions = array_column($professionOptions, 'label');

            return $this->success([
                'nationalities' => $nationalities,
                'locations' => $locations,
                'professions' => $professions
            ], 'Search options retrieved successfully');

        } catch (\Exception $e) {
            \Log::error('Failed to get search options', [
                'error' => $e->getMessage()
            ]);
            return $this->serverError('Failed to retrieve search options', $e->getMessage());
        }
    }

    /**
     * Debug endpoint to check actual location data in database
     */
    public function debugLocations(): JsonResponse
    {
        try {
            // Get all unique countries from worker profiles
            $workerProfileCountries = \DB::table('worker_profiles')
                ->select('country_of_residence')
                ->whereNotNull('country_of_residence')
                ->where('country_of_residence', '!=', '')
                ->distinct()
                ->pluck('country_of_residence')
                ->toArray();

            // Note: country_of_residence removed from users table
            $userCountries = [];

            // Get enum countries
            $enumCountries = \App\Enums\Country::getOptions();

            return $this->success([
                'worker_profile_countries' => $workerProfileCountries,
                'user_countries' => $userCountries,
                'enum_countries' => $enumCountries,
                'total_worker_profiles' => \DB::table('worker_profiles')->count(),
                'total_users' => \DB::table('users')->count()
            ], 'Location debug data retrieved successfully');

        } catch (\Exception $e) {
            \Log::error('Failed to get debug locations', [
                'error' => $e->getMessage()
            ]);
            return $this->serverError('Failed to retrieve debug locations', $e->getMessage());
        }
    }

    /**
     * Store a newly created worker profile.
     *
     * @OA\Post(
     *     path="/api/v1/worker-profiles",
     *     tags={"Worker Profiles"},
     *     summary="Create a new worker profile",
     *     description="Create a new worker profile for the authenticated user (workers only)",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"nationality", "education", "experience"},
     *             @OA\Property(property="nationality", type="string", example="American"),
     *             @OA\Property(property="education", type="string", example="Bachelor's Degree in Computer Science"),
     *             @OA\Property(property="experience", type="integer", example=5, description="Years of experience"),
     *             @OA\Property(property="skills", type="array", @OA\Items(type="string"), example={"PHP", "Laravel", "JavaScript", "MySQL"}),
     *             @OA\Property(property="interests", type="array", @OA\Items(type="string"), example={"Web Development", "Machine Learning", "Startups"})
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Worker profile created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Worker profile created successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/WorkerProfile")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthenticated"))
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized - Worker role required",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthorized"))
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
     * @param CreateWorkerProfileRequest $request
     * @return JsonResponse
     */
    public function store(CreateWorkerProfileRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $data['user_id'] = $request->user()->id;

            // Validate and correct profession spelling if provided
            if (isset($data['profession']) && !empty($data['profession'])) {
                try {
                    $professionValidationService = app(\App\Application\Services\ProfessionValidationService::class);
                    $validation = $professionValidationService->validateProfession($data['profession']);
                    
                    // If spelling correction is available, use the corrected spelling
                    if ($validation['corrected'] && $validation['corrected'] !== $data['profession']) {
                        \Log::info('Profession spelling corrected during profile creation', [
                            'original' => $data['profession'],
                            'corrected' => $validation['corrected']
                        ]);
                        $data['profession'] = $validation['corrected'];
                    }
                    
                    // Classify profession type
                    $professionClassificationService = app(\App\Application\Services\ProfessionClassificationService::class);
                    $data['profession_type'] = $professionClassificationService->classifyProfession($data['profession']);
                } catch (\Exception $e) {
                    \Log::warning('Failed to validate/correct profession during profile creation', [
                        'profession' => $data['profession'],
                        'error' => $e->getMessage()
                    ]);
                    // Continue with original profession if validation fails
                    if (isset($data['profession'])) {
                        $professionClassificationService = app(\App\Application\Services\ProfessionClassificationService::class);
                        $data['profession_type'] = $professionClassificationService->classifyProfession($data['profession']);
                    }
                }
            }

            $dto = CreateWorkerProfileDTO::fromArray($data);
            $profile = $this->workerProfileService->createProfile($dto);

            return $this->created(
                new WorkerProfileResource($profile),
                'Worker profile created successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to create worker profile', $e->getMessage());
        }
    }

    /**
     * Display the specified worker profile.
     *
     * @OA\Get(
     *     path="/api/v1/worker-profiles/{id}",
     *     tags={"Worker Profiles"},
     *     summary="Get worker profile details",
     *     description="Retrieve detailed information about a specific worker profile",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Worker Profile ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Worker profile retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Worker profile retrieved successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/WorkerProfile")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Worker profile not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Worker profile not found"))
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Failed to retrieve worker profile"),
     *             @OA\Property(property="error", type="string")
     *         )
     *     )
     * )
     * 
     * @param int $id
     * @return JsonResponse
     */
    public function show(Request $request, int $id): JsonResponse
    {
        try {
            \Log::info('WorkerProfileController::show called', [
                'profile_id' => $id,
                'user_id' => $request->user()?->id,
                'user_role' => $request->user()?->role
            ]);

            $profile = $this->workerProfileService->getProfileById($id);

            if (!$profile) {
                \Log::warning('Worker profile not found', ['profile_id' => $id]);
                return $this->notFound('Worker profile');
            }

            \Log::info('Worker profile found', [
                'profile_id' => $profile->id,
                'user_id' => $profile->user_id,
                'has_user_id' => !empty($profile->user_id)
            ]);

            // Check subscription and plan type before allowing profile view
            $user = $request->user();
            
            // Get company_id - check multiple sources for company admin users
            $companyId = null;
            if ($user && ($user->isCompanyAdmin() || $user->isHRCompany())) {
                // For company admins, prioritize checking if they own a company
                // (company.user_id = user.id) over the company_id field which might be wrong
                if ($user->isCompanyAdmin()) {
                    // Check if user owns a company (company.user_id = user.id)
                    $ownedCompany = \App\Domain\Entities\Company::where('user_id', $user->id)->first();
                    if ($ownedCompany) {
                        $companyId = $ownedCompany->id;
                    } else {
                        // Fallback: check the company relationship
                        $company = $user->company;
                        if ($company) {
                            $companyId = $company->id;
                        } else {
                            // Last resort: use company_id from user (might be wrong)
                            $companyId = $user->company_id;
                        }
                    }
                } else {
                    // For HR users, use company_id directly (they belong to a company)
                    $companyId = $user->company_id;
                }
            }
            
            \Log::info('Company ID determined', [
                'company_id' => $companyId,
                'user_id' => $user?->id,
                'is_company_admin' => $user?->isCompanyAdmin(),
                'is_hr' => $user?->isHRCompany(),
                'is_super_admin' => $user?->isSuperAdmin()
            ]);
            
            // Fallback: try request input
            if (!$companyId) {
                $companyId = $request->input('company_id');
            }
            
            // Check subscription permission for company users (super admins bypass)
            if ($companyId && $user && !$user->isSuperAdmin()) {
                $subscriptionService = app(\App\Application\Services\CompanySubscriptionService::class);
                
                // Get the worker's user ID from the profile (not the profile ID)
                $workerUserId = $profile->user_id ?? null;
                
                \Log::info('Checking subscription permission', [
                    'company_id' => $companyId,
                    'worker_user_id' => $workerUserId,
                    'profile_id' => $id
                ]);
                
                if (!$workerUserId) {
                    \Log::warning('Worker profile missing user_id', [
                        'profile_id' => $id,
                        'company_id' => $companyId,
                        'profile_data' => $profile->toArray()
                    ]);
                    return $this->forbidden('Worker profile is missing user information.');
                }
                
                // Check if company can view this specific worker profile
                // Pass the worker's user ID, not the profile ID
                $canView = $subscriptionService->canCompanyViewWorkerProfile($companyId, $workerUserId);
                
                \Log::info('Subscription permission check result', [
                    'company_id' => $companyId,
                    'worker_user_id' => $workerUserId,
                    'profile_id' => $id,
                    'can_view' => $canView
                ]);
                
                if (!$canView) {
                    \Log::info('Access denied to worker profile', [
                        'company_id' => $companyId,
                        'worker_user_id' => $workerUserId,
                        'profile_id' => $id
                    ]);
                    return $this->forbidden('You need an active subscription to view worker profiles. Please subscribe to access this feature.');
                }
                
                // Record profile view usage (only increment once per company-profile pair)
                // Use profile ID for recording views
                $result = $subscriptionService->recordProfileView($companyId, $id);
                \Log::info('Profile view recorded', [
                    'profile_id' => $id,
                    'company_id' => $companyId,
                    'result' => $result,
                ]);
            } elseif ($companyId) {
                \Log::info('Profile view allowed (super admin or no company)', [
                    'profile_id' => $id,
                    'company_id' => $companyId,
                    'user_id' => $user?->id,
                ]);
            }

            return $this->success(
                new WorkerProfileResource($profile),
                'Worker profile retrieved successfully'
            );

        } catch (\Exception $e) {
            \Log::error('Error in WorkerProfileController::show', [
                'profile_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->serverError('Failed to retrieve worker profile', $e->getMessage());
        }
    }

    /**
     * Update the specified worker profile.
     *
     * @OA\Put(
     *     path="/api/v1/worker-profiles/{id}",
     *     tags={"Worker Profiles"},
     *     summary="Update worker profile",
     *     description="Update worker profile information (profile owner only)",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Worker Profile ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="nationality", type="string", example="Canadian"),
     *             @OA\Property(property="education", type="string", example="Master's Degree in Software Engineering"),
     *             @OA\Property(property="experience", type="integer", example=7, description="Years of experience"),
     *             @OA\Property(property="skills", type="array", @OA\Items(type="string"), example={"PHP", "Laravel", "Vue.js", "PostgreSQL", "Docker"}),
     *             @OA\Property(property="interests", type="array", @OA\Items(type="string"), example={"Full Stack Development", "DevOps", "Open Source"})
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Worker profile updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Worker profile updated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/WorkerProfile")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthenticated"))
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized - Can only update own profile",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthorized"))
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Worker profile not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Worker profile not found"))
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
     * @param UpdateWorkerProfileRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(UpdateWorkerProfileRequest $request, int $id): JsonResponse
    {
        try {
            $dto = UpdateWorkerProfileDTO::fromArray($request->validated());
            $profile = $this->workerProfileService->updateProfile($id, $dto);

            if (!$profile) {
                return $this->notFound('Worker profile');
            }

            return $this->success(
                new WorkerProfileResource($profile),
                'Worker profile updated successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to update worker profile', $e->getMessage());
        }
    }

    /**
     * Remove the specified worker profile.
     *
     * @OA\Delete(
     *     path="/api/v1/worker-profiles/{id}",
     *     tags={"Worker Profiles"},
     *     summary="Delete worker profile",
     *     description="Delete worker profile (profile owner only)",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Worker Profile ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Worker profile deleted successfully",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Worker profile deleted successfully"))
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
     *         description="Worker profile not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Worker profile not found"))
     *     )
     * )
     * 
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $deleted = $this->workerProfileService->deleteProfile($id);

            if (!$deleted) {
                return $this->notFound('Worker profile');
            }

            return $this->noContent('Worker profile deleted successfully');

        } catch (\Exception $e) {
            return $this->serverError('Failed to delete worker profile', $e->getMessage());
        }
    }

    /**
     * Get matching jobs for the authenticated worker.
     *
     * @OA\Get(
     *     path="/api/v1/worker/me/matching-jobs",
     *     tags={"Worker Profiles"},
     *     summary="Get matching jobs for worker",
     *     description="Retrieve jobs that match the authenticated worker's skills and profile",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Matching jobs retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Matching jobs retrieved successfully"),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Job")),
     *             @OA\Property(property="count", type="integer", example=12)
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthenticated"))
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized - Worker role required",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthorized"))
     *     )
     * )
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function matchingJobs(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $jobs = $this->workerProfileService->getMatchingJobs($user->id);

            return $this->success(
                JobResource::collection($jobs),
                'Matching jobs retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve matching jobs', $e->getMessage());
        }
    }

    /**
     * Upload CV file.
     *
     * @OA\Post(
     *     path="/api/v1/worker/me/upload-cv",
     *     tags={"Worker Profiles"},
     *     summary="Upload CV file",
     *     description="Upload CV file for the authenticated worker's profile",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(
     *                     property="cv",
     *                     type="string",
     *                     format="binary",
     *                     description="CV file (PDF, DOC, DOCX - max 5MB)"
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="CV uploaded successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="CV uploaded successfully"),
     *             @OA\Property(property="cv_path", type="string", example="worker-profiles/cvs/cv_123.pdf"),
     *             @OA\Property(property="cv_url", type="string", format="url", example="https://example.com/storage/worker-profiles/cvs/cv_123.pdf")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthenticated"))
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized - Worker role required",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthorized"))
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Worker profile not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Worker profile not found"))
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="The cv field is required."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function uploadCV(Request $request): JsonResponse
    {
        // Allow common CV formats: PDF, Word, and text/RTF (up to 5MB)
        $request->validate([
            'cv' => 'required|file|mimes:pdf,doc,docx,txt,rtf|max:5120'
        ]);

        try {
            $user = $request->user();
            $profile = $user->workerProfile;

            if (!$profile) {
                $nameParts = explode(' ', $user->name ?? '', 2);
                $profile = $user->workerProfile()->create([
                    'first_name' => $nameParts[0] ?? '',
                    'last_name' => $nameParts[1] ?? '',
                    'show_to_companies' => false,
                ]);
            }

            $cvPath = $this->workerProfileService->uploadCV($profile->id, $request->file('cv'));

            return $this->success(
                [
                    'cv_path' => $cvPath,
                    'cv_url' => asset('storage/' . $cvPath),
                ],
                'CV uploaded successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to upload CV', $e->getMessage());
        }
    }

    /**
     * Add a skill to worker profile.
     *
     * @OA\Post(
     *     path="/api/v1/worker/me/skills",
     *     tags={"Worker Profiles"},
     *     summary="Add skill to worker profile",
     *     description="Add a new skill to the authenticated worker's profile",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"skill"},
     *             @OA\Property(property="skill", type="string", maxLength=50, example="Node.js")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Skill added successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Skill added successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/WorkerProfile")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthenticated"))
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized - Worker role required",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthorized"))
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Worker profile not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Worker profile not found"))
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="The skill field is required."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function addSkill(Request $request): JsonResponse
    {
        $request->validate([
            'skill' => 'required|string|max:50'
        ]);

        try {
            $user = $request->user();
            $profile = $user->workerProfile;

            if (!$profile) {
                return $this->notFound('Worker profile');
            }

            $updatedProfile = $this->workerProfileService->addSkill($profile->id, $request->skill);

            return $this->success(
                new WorkerProfileResource($updatedProfile),
                'Skill added successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to add skill', $e->getMessage());
        }
    }

    /**
     * Remove a skill from worker profile.
     *
     * @OA\Delete(
     *     path="/api/v1/worker/me/skills",
     *     tags={"Worker Profiles"},
     *     summary="Remove skill from worker profile",
     *     description="Remove a skill from the authenticated worker's profile",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"skill"},
     *             @OA\Property(property="skill", type="string", maxLength=50, example="PHP")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Skill removed successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Skill removed successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/WorkerProfile")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthenticated"))
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized - Worker role required",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthorized"))
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Worker profile not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Worker profile not found"))
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="The skill field is required."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function removeSkill(Request $request): JsonResponse
    {
        $request->validate([
            'skill' => 'required|string|max:50'
        ]);

        try {
            $user = $request->user();
            $profile = $user->workerProfile;

            if (!$profile) {
                return $this->notFound('Worker profile');
            }

            $updatedProfile = $this->workerProfileService->removeSkill($profile->id, $request->skill);

            return $this->success(
                new WorkerProfileResource($updatedProfile),
                'Skill removed successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to remove skill', $e->getMessage());
        }
    }

    /**
     * Upload profile photo.
     *
     * @OA\Post(
     *     path="/api/v1/worker/me/upload-profile-photo",
     *     tags={"Worker Profiles"},
     *     summary="Upload profile photo",
     *     description="Upload profile photo for the authenticated worker's profile",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(
     *                     property="profile_photo",
     *                     type="string",
     *                     format="binary",
     *                     description="Profile photo file (JPG, PNG - max 5MB)"
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Profile photo uploaded successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Profile photo uploaded successfully"),
     *             @OA\Property(property="profile_photo_path", type="string", example="profile-photos/photo_123.jpg"),
     *             @OA\Property(property="profile_photo_url", type="string", format="url", example="https://example.com/storage/profile-photos/photo_123.jpg")
     *         )
     *     )
     * )
     */
    public function uploadProfilePhoto(Request $request): JsonResponse
    {
        $request->validate([
            // Allow profile photos up to 10 MB
            'profile_photo' => 'required|file|mimes:jpeg,jpg,png,webp|max:10240'
        ]);

        try {
            $user = $request->user();
            $profile = $user->workerProfile;

            // Auto-create minimal worker profile if missing
            if (!$profile) {
                $nameParts = explode(' ', $user->name ?? '', 2);
                $profile = $user->workerProfile()->create([
                    'first_name' => $nameParts[0] ?? '',
                    'last_name' => $nameParts[1] ?? '',
                    'show_to_companies' => false,
                ]);
            }

            $photoPath = $this->workerProfileService->uploadProfilePhoto($profile->id, $request->file('profile_photo'));

            return $this->success(
                [
                    'profile_photo_path' => $photoPath,
                    'profile_photo_url' => asset('storage/' . $photoPath),
                ],
                'Profile photo uploaded successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to upload profile photo', $e->getMessage());
        }
    }

    /**
     * Upload cover photo.
     *
     * @OA\Post(
     *     path="/api/v1/worker/me/upload-cover-photo",
     *     tags={"Worker Profiles"},
     *     summary="Upload cover photo",
     *     description="Upload cover photo for the authenticated worker's profile",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(
     *                     property="cover_photo",
     *                     type="string",
     *                     format="binary",
     *                     description="Cover photo file (JPG, PNG - max 5MB)"
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Cover photo uploaded successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Cover photo uploaded successfully"),
     *             @OA\Property(property="cover_photo_path", type="string", example="cover-photos/cover_123.jpg"),
     *             @OA\Property(property="cover_photo_url", type="string", format="url", example="https://example.com/storage/cover-photos/cover_123.jpg")
     *         )
     *     )
     * )
     */
    public function uploadCoverPhoto(Request $request): JsonResponse
    {
        $request->validate([
            'cover_photo' => 'required|file|mimes:jpeg,jpg,png,webp|max:5120'
        ]);

        try {
            $user = $request->user();
            $profile = $user->workerProfile;

            if (!$profile) {
                $nameParts = explode(' ', $user->name ?? '', 2);
                $profile = $user->workerProfile()->create([
                    'first_name' => $nameParts[0] ?? '',
                    'last_name' => $nameParts[1] ?? '',
                    'show_to_companies' => false,
                ]);
            }

            $photoPath = $this->workerProfileService->uploadCoverPhoto($profile->id, $request->file('cover_photo'));

            return $this->success(
                [
                    'cover_photo_path' => $photoPath,
                    'cover_photo_url' => asset('storage/' . $photoPath),
                ],
                'Cover photo uploaded successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to upload cover photo', $e->getMessage());
        }
    }

    /**
     * Update personal information section.
     *
     * @OA\Put(
     *     path="/api/v1/worker/me/personal-information",
     *     tags={"Worker Profiles"},
     *     summary="Update personal information",
     *     description="Update personal information section of the authenticated worker's profile",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"first_name", "last_name", "birth_date", "country_of_residence", "nationality", "gender", "phone_number", "phone_country_code"},
     *             @OA\Property(property="first_name", type="string", example="John"),
     *             @OA\Property(property="last_name", type="string", example="Doe"),
     *             @OA\Property(property="birth_date", type="string", format="date", example="1990-05-15"),
     *             @OA\Property(property="country_of_residence", type="string", example="United States"),
     *             @OA\Property(property="nationality", type="string", example="American"),
     *             @OA\Property(property="worker_type", type="string", enum={"employee", "contractor", "freelancer", "consultant", "intern", "student"}, example="employee"),
     *             @OA\Property(property="gender", type="string", enum={"male", "female"}, example="male"),
     *             @OA\Property(property="phone_number", type="string", example="1234567890"),
     *             @OA\Property(property="phone_country_code", type="string", example="+1"),
     *             @OA\Property(property="languages", type="array", @OA\Items(type="string"), example={"English", "Arabic", "French"})
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Personal information updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Personal information updated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/WorkerProfile")
     *         )
     *     )
     * )
     */
    public function updatePersonalInformation(UpdatePersonalInformationRequest $request): JsonResponse
    {
        try {
            $user = $request->user();
            $profile = $user->workerProfile;

            // Auto-create minimal worker profile if missing (e.g. after simple registration or Google sign-up)
            if (!$profile) {
                $nameParts = explode(' ', $user->name ?? '', 2);
                $profile = $user->workerProfile()->create([
                    'first_name' => $nameParts[0] ?? '',
                    'last_name' => $nameParts[1] ?? '',
                    'show_to_companies' => false,
                ]);
            }

            $data = $request->validated();
            
            // Debug: Log the received data
            \Log::info('Personal information update data:', $data);
            \Log::info('Birth date specifically:', [
                'birth_date' => $data['birth_date'] ?? 'null',
                'birth_date_type' => gettype($data['birth_date'] ?? null),
                'birth_date_raw' => $data['birth_date'] ?? 'null'
            ]);
            
            // Validate and correct profession spelling if provided
            $professionType = null;
            if (isset($data['profession']) && !empty($data['profession'])) {
                try {
                    $professionValidationService = app(\App\Application\Services\ProfessionValidationService::class);
                    $validation = $professionValidationService->validateProfession($data['profession']);
                    
                    // If spelling correction is available, use the corrected spelling
                    if ($validation['corrected'] && $validation['corrected'] !== $data['profession']) {
                        \Log::info('Profession spelling corrected during profile update', [
                            'original' => $data['profession'],
                            'corrected' => $validation['corrected']
                        ]);
                        $data['profession'] = $validation['corrected'];
                    }
                    
                    // Classify profession type
                    $professionClassificationService = app(\App\Application\Services\ProfessionClassificationService::class);
                    $professionType = $professionClassificationService->classifyProfession($data['profession']);
                } catch (\Exception $e) {
                    \Log::warning('Failed to validate/correct profession during profile update', [
                        'profession' => $data['profession'],
                        'error' => $e->getMessage()
                    ]);
                    // Continue with original profession if validation fails
                    if (isset($data['profession'])) {
                        $professionClassificationService = app(\App\Application\Services\ProfessionClassificationService::class);
                        $professionType = $professionClassificationService->classifyProfession($data['profession']);
                    }
                }
            }
            
            // Update user table fields
            // Note: Personal fields now only exist in worker_profiles table

            // Update worker profile fields
            // Only update fields that are provided (use null coalescing for optional fields)
            $profileUpdateData = [
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'birth_date' => $data['birth_date'] ?? null,
                'country_of_residence' => $data['country_of_residence'] ?? null,
                'gender' => $data['gender'] ?? null,
                'phone_number' => $data['phone_number'] ?? null,
                'phone_country_code' => $data['phone_country_code'] ?? null,
                'nationality' => $data['nationality'] ?? null,
                'profession' => $data['profession'] ?? null,
                'profession_type' => $professionType,
                'worker_type' => $data['worker_type'] ?? null,
                'has_driver_license' => $data['has_driver_license'] ?? null,
                'languages' => $data['languages'] ?? [],
            ];
            
            \Log::info('Updating worker profile with:', $profileUpdateData);
            
            $profile->update($profileUpdateData);

            // Refresh both profile and user to get updated data
            $profile->refresh();
            $user->refresh();
            $profile->load('user'); // Ensure user relationship is loaded with fresh data

            // Debug: Log the updated data
            \Log::info('After refresh - Profile data:', [
                'profile_first_name' => $profile->first_name,
                'profile_last_name' => $profile->last_name,
                'profile_birth_date' => $profile->birth_date,
                'profile_nationality' => $profile->nationality,
                'profile_languages' => $profile->languages
            ]);

            \Log::info('After refresh - Profile user relationship:', [
                'user_name' => $profile->user->name,
                'user_email' => $profile->user->email,
                'user_role' => $profile->user->role,
            ]);

            return $this->success(
                new WorkerProfileResource($profile),
                'Personal information updated successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to update personal information', $e->getMessage());
        }
    }

    /**
     * Update education section.
     *
     * @OA\Put(
     *     path="/api/v1/worker/me/education",
     *     tags={"Worker Profiles"},
     *     summary="Update education information",
     *     description="Update education records section of the authenticated worker's profile",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"education_records"},
     *             @OA\Property(
     *                 property="education_records",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="education_level", type="string", enum={"high_school", "diploma", "bachelor", "masters", "doctorate"}, example="bachelor"),
     *                     @OA\Property(property="university", type="string", example="Harvard University"),
     *                     @OA\Property(property="major", type="string", example="Computer Science"),
     *                     @OA\Property(property="education_country", type="string", example="United States"),
     *                     @OA\Property(property="graduation_date", type="string", format="date", example="2020-06-15")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Education information updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Education information updated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/WorkerProfile")
     *         )
     *     )
     * )
     */
    public function updateEducation(UpdateEducationRequest $request): JsonResponse
    {
        try {
            $user = $request->user();
            $profile = $user->workerProfile;

            if (!$profile) {
                $nameParts = explode(' ', $user->name ?? '', 2);
                $profile = $user->workerProfile()->create([
                    'first_name' => $nameParts[0] ?? '',
                    'last_name' => $nameParts[1] ?? '',
                    'show_to_companies' => false,
                ]);
            }

            $data = $request->validated();
            $profile->update(['education_records' => $data['education_records']]);
            $profile->refresh();

            return $this->success(
                new WorkerProfileResource($profile),
                'Education information updated successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to update education information', $e->getMessage());
        }
    }

    /**
     * Update work experience section.
     *
     * @OA\Put(
     *     path="/api/v1/worker/me/work-experience",
     *     tags={"Worker Profiles"},
     *     summary="Update work experience information",
     *     description="Update work experience records section of the authenticated worker's profile",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"work_experiences"},
     *             @OA\Property(
     *                 property="work_experiences",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="job_title", type="string", example="Software Engineer"),
     *                     @OA\Property(property="company_name", type="string", example="Tech Corp"),
     *                     @OA\Property(property="company_industry", type="string", example="Technology"),
     *                     @OA\Property(property="job_location", type="string", example="United States"),
     *                     @OA\Property(property="city", type="string", example="San Francisco"),
     *                     @OA\Property(property="start_date", type="string", format="date", example="2020-01-01"),
     *                     @OA\Property(property="is_current_job", type="boolean", example=false),
     *                     @OA\Property(property="end_date", type="string", format="date", example="2022-12-31"),
     *                     @OA\Property(property="description", type="string", example="Developed web applications using Laravel")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Work experience updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Work experience updated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/WorkerProfile")
     *         )
     *     )
     * )
     */
    public function updateWorkExperience(UpdateWorkExperienceRequest $request): JsonResponse
    {
        try {
            $user = $request->user();
            $profile = $user->workerProfile;

            if (!$profile) {
                $nameParts = explode(' ', $user->name ?? '', 2);
                $profile = $user->workerProfile()->create([
                    'first_name' => $nameParts[0] ?? '',
                    'last_name' => $nameParts[1] ?? '',
                    'show_to_companies' => false,
                ]);
            }

            $data = $request->validated();
            $updatePayload = [
                'work_experiences' => $data['work_experiences']
            ];

            if (array_key_exists('experience', $data)) {
                $updatePayload['experience'] = $data['experience'];
            }

            $profile->update($updatePayload);
            $profile->refresh();

            return $this->success(
                new WorkerProfileResource($profile),
                'Work experience updated successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to update work experience', $e->getMessage());
        }
    }

    /**
     * Update job preferences section.
     *
     * @OA\Put(
     *     path="/api/v1/worker/me/job-preferences",
     *     tags={"Worker Profiles"},
     *     summary="Update job preferences",
     *     description="Update job preferences section of the authenticated worker's profile",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="desired_professional_level", type="string", enum={"entry", "junior", "mid_level", "senior", "lead", "executive"}, example="mid_level"),
     *             @OA\Property(property="desired_job_titles", type="array", @OA\Items(type="string"), example={"Software Engineer", "Full Stack Developer"}),
     *             @OA\Property(property="desired_countries", type="array", @OA\Items(type="string"), example={"United States", "Canada"}),
     *             @OA\Property(property="desired_work_type", type="string", enum={"full_time", "part_time", "contract", "freelance", "internship", "remote"}, example="full_time"),
     *             @OA\Property(property="expected_salary", type="string", example="$80,000 - $100,000 per year")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Job preferences updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Job preferences updated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/WorkerProfile")
     *         )
     *     )
     * )
     */
    public function updateJobPreferences(UpdateJobPreferencesRequest $request): JsonResponse
    {
        try {
            $user = $request->user();
            $profile = $user->workerProfile;

            if (!$profile) {
                $nameParts = explode(' ', $user->name ?? '', 2);
                $profile = $user->workerProfile()->create([
                    'first_name' => $nameParts[0] ?? '',
                    'last_name' => $nameParts[1] ?? '',
                    'show_to_companies' => false,
                ]);
            }

            $data = $request->validated();
            $profile->update([
                'desired_professional_level' => $data['desired_professional_level'] ?? null,
                'desired_job_titles' => $data['desired_job_titles'] ?? null,
                'desired_countries' => $data['desired_countries'] ?? null,
                'desired_work_type' => $data['desired_work_type'] ?? null,
                'expected_salary' => $data['expected_salary'] ?? null,
            ]);
            $profile->refresh();

            return $this->success(
                new WorkerProfileResource($profile),
                'Job preferences updated successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to update job preferences', $e->getMessage());
        }
    }

    /**
     * Update profile summary (bio) section.
     *
     * @OA\Put(
     *     path="/api/v1/worker/me/profile-summary",
     *     tags={"Worker Profiles"},
     *     summary="Update profile summary",
     *     description="Update the bio/professional summary section of the authenticated worker's profile",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"bio"},
     *             @OA\Property(property="bio", type="string", example="Experienced software engineer with 5+ years in web development...")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Profile summary updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Profile summary updated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/WorkerProfile")
     *         )
     *     )
     * )
     */
    public function updateProfileSummary(UpdateProfileSummaryRequest $request): JsonResponse
    {
        try {
            $user = $request->user();
            $profile = $user->workerProfile;

            if (!$profile) {
                $nameParts = explode(' ', $user->name ?? '', 2);
                $profile = $user->workerProfile()->create([
                    'first_name' => $nameParts[0] ?? '',
                    'last_name' => $nameParts[1] ?? '',
                    'show_to_companies' => false,
                ]);
            }

            $data = $request->validated();
            $profile->update(['bio' => $data['bio']]);
            $profile->refresh();

            return $this->success(
                new WorkerProfileResource($profile),
                'Profile summary updated successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to update profile summary', $e->getMessage());
        }
    }

    /**
     * Show the authenticated user's worker profile.
     *
     * @OA\Get(
     *     path="/api/v1/worker/me",
     *     tags={"User Profile"},
     *     summary="Get my worker profile",
     *     description="Retrieve the authenticated user's worker profile",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Worker profile retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Worker profile retrieved successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/WorkerProfile")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Worker profile not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Worker profile not found"))
     *     )
     * )
     */
    public function showMyProfile(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $profile = $user->workerProfile;

            if (!$profile) {
                return $this->notFound('Worker profile');
            }

            return $this->success(
                new WorkerProfileResource($profile),
                'Worker profile retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve worker profile', $e->getMessage());
        }
    }

    /**
     * Update the authenticated user's worker profile.
     *
     * @OA\Put(
     *     path="/api/v1/worker/me",
     *     tags={"User Profile"},
     *     summary="Update my worker profile",
     *     description="Update the authenticated user's worker profile",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="nationality", type="string", example="Canadian"),
     *             @OA\Property(property="education", type="string", example="Master's Degree in Software Engineering"),
     *             @OA\Property(property="experience", type="integer", example=7, description="Years of experience"),
     *             @OA\Property(property="skills", type="array", @OA\Items(type="string"), example={"PHP", "Laravel", "Vue.js", "PostgreSQL", "Docker"}),
     *             @OA\Property(property="interests", type="array", @OA\Items(type="string"), example={"Full Stack Development", "DevOps", "Open Source"})
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Worker profile updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Worker profile updated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/WorkerProfile")
     *         )
     *     )
     * )
     */
    public function updateMyProfile(UpdateWorkerProfileRequest $request): JsonResponse
    {
        try {
            $user = $request->user();
            $profile = $user->workerProfile;

            if (!$profile) {
                return $this->notFound('Worker profile');
            }

            $data = $request->validated();
            
            // Validate and correct profession spelling if provided
            if (isset($data['profession']) && !empty($data['profession'])) {
                try {
                    $professionValidationService = app(\App\Application\Services\ProfessionValidationService::class);
                    $validation = $professionValidationService->validateProfession($data['profession']);
                    
                    // If spelling correction is available, use the corrected spelling
                    if ($validation['corrected'] && $validation['corrected'] !== $data['profession']) {
                        \Log::info('Profession spelling corrected during profile update', [
                            'original' => $data['profession'],
                            'corrected' => $validation['corrected']
                        ]);
                        $data['profession'] = $validation['corrected'];
                    }
                    
                    // Classify profession type
                    $professionClassificationService = app(\App\Application\Services\ProfessionClassificationService::class);
                    $data['profession_type'] = $professionClassificationService->classifyProfession($data['profession']);
                } catch (\Exception $e) {
                    \Log::warning('Failed to validate/correct profession during profile update', [
                        'profession' => $data['profession'],
                        'error' => $e->getMessage()
                    ]);
                    // Continue with original profession if validation fails
                    if (isset($data['profession'])) {
                        $professionClassificationService = app(\App\Application\Services\ProfessionClassificationService::class);
                        $data['profession_type'] = $professionClassificationService->classifyProfession($data['profession']);
                    }
                }
            }
            
            $dto = UpdateWorkerProfileDTO::fromArray($data);
            $updatedProfile = $this->workerProfileService->updateProfile($profile->id, $dto);

            return $this->success(
                new WorkerProfileResource($updatedProfile),
                'Worker profile updated successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to update worker profile', $e->getMessage());
        }
    }

    /**
     * Delete the authenticated user's worker profile.
     *
     * @OA\Delete(
     *     path="/api/v1/worker/me",
     *     tags={"User Profile"},
     *     summary="Delete my worker profile",
     *     description="Delete the authenticated user's worker profile",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Worker profile deleted successfully",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Worker profile deleted successfully"))
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Worker profile not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Worker profile not found"))
     *     )
     * )
     */
    public function destroyMyProfile(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $profile = $user->workerProfile;

            if (!$profile) {
                return $this->notFound('Worker profile');
            }

            $deleted = $this->workerProfileService->deleteProfile($profile->id);

            if (!$deleted) {
                return $this->notFound('Worker profile');
            }

            return $this->noContent('Worker profile deleted successfully');

        } catch (\Exception $e) {
            return $this->serverError('Failed to delete worker profile', $e->getMessage());
        }
    }

    /**
     * Download CV for a worker profile (company subscription required).
     *
     * @OA\Get(
     *     path="/api/v1/worker-profiles/{id}/download-cv",
     *     tags={"Worker Profiles"},
     *     summary="Download worker CV",
     *     description="Download CV for a specific worker profile. Requires company subscription.",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Worker profile ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="CV downloaded successfully",
     *         @OA\MediaType(
     *             mediaType="application/pdf",
     *             @OA\Schema(type="string", format="binary")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Subscription required or limit reached",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Subscription required"))
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Worker profile or CV not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="CV not found"))
     *     )
     * )
     */
    public function downloadCV(Request $request, int $id): JsonResponse|\Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        try {
            $workerProfile = $this->workerProfileService->getProfileById($id);
            
            if (!$workerProfile) {
                return $this->notFound('Worker profile');
            }

            // Check if worker has a CV uploaded
            // CVs are stored in the 'public' disk, so path is relative to storage/app/public/
            $cvPath = $workerProfile->cv_path;
            if (!$cvPath) {
                return $this->notFound('CV not found for this worker');
            }
            
            // Ensure path includes 'public/' prefix for storage_path check
            $fullPath = Storage::disk('public')->path($cvPath);
            if (!file_exists($fullPath)) {
                return $this->notFound('CV file not found for this worker');
            }

            // Record CV download usage (middleware already checked subscription)
            $companyId = $request->input('company_id');
            if ($companyId) {
                $subscriptionService = app(\App\Application\Services\CompanySubscriptionService::class);
                $subscriptionService->recordCvDownload($companyId, $id);
            }

            // Determine original extension to keep correct file type on download
            $extension = pathinfo($cvPath, PATHINFO_EXTENSION) ?: 'pdf';
            $safeExtension = in_array(strtolower($extension), ['pdf', 'doc', 'docx', 'txt', 'rtf'])
                ? strtolower($extension)
                : 'pdf';

            $downloadName = $workerProfile->user->name . '_CV.' . $safeExtension;

            // Return file download with appropriate filename
            return response()->download($fullPath, $downloadName);

        } catch (\Exception $e) {
            return $this->serverError('Failed to download CV', $e->getMessage());
        }
    }
}
