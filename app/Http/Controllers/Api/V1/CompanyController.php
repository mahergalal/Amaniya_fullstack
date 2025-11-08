<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Company\CreateCompanyRequest;
use App\Http\Requests\Company\UpdateCompanyRequest;
use App\Http\Requests\Company\CreateHRUserRequest;
use App\Http\Requests\Company\UpdateHRUserRequest;
use App\Http\Resources\CompanyResource;
use App\Http\Resources\UserResource;
use App\Http\Resources\JobResource;
use App\Http\Traits\HasApiResponse;
use App\Http\Traits\HasPagination;
use App\Http\Traits\HasFiltering;
use App\Application\Interfaces\CompanyServiceInterface;
use App\Application\Interfaces\AuthServiceInterface;
use App\Application\DTOs\CreateCompanyDTO;
use App\Application\DTOs\UpdateCompanyDTO;
use App\Application\DTOs\CreateHRUserDTO;
use App\Application\DTOs\UpdateHRUserDTO;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Domain\Repositories\JobRepositoryInterface;
use App\Enums\JobStatus;

/**
 * Company Controller
 * 
 * Handles company-related operations including CRUD and business management.
 * Follows clean architecture by delegating business logic to CompanyService.
 */
class CompanyController extends Controller
{
    use HasApiResponse, HasPagination, HasFiltering;

    public function __construct(
        private readonly CompanyServiceInterface $companyService,
        private readonly AuthServiceInterface $authService,
        private readonly JobRepositoryInterface $jobRepository
    ) {
        // Middleware is applied in routes/api_v1.php
    }

    /**
     * Display a listing of companies.
     *
     * @OA\Get(
     *     path="/api/v1/companies",
     *     tags={"Companies"},
     *     summary="Get list of companies",
     *     description="Retrieve paginated list of companies with optional filtering",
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
     *         description="Search term for company name or industry",
     *         required=false,
     *         @OA\Schema(type="string", example="tech")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Companies retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Companies retrieved successfully"),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Company"))
     *         )
     *     )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        try {
            // Get all filter parameters including pagination and sorting
            $filters = $request->only([
                'search', 'industry', 'size', 'location', 'founded_from', 'founded_to',
                'sort_by', 'sort_direction'
            ]);
            
            // Support both 'limit' and 'per_page' for backward compatibility
            $perPage = $request->get('limit', $request->get('per_page', 15));
            $perPage = min(max(1, $perPage), 100); // Limit to 100 items per page
            
            $companies = $this->companyService->getCompaniesPaginated($filters, $perPage);

            return $this->success(
                CompanyResource::collection($companies->items()),
                'Companies retrieved successfully',
                200,
                $this->createPaginationMetadata($companies)
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve companies', $e->getMessage());
        }
    }

    /**
     * Store a newly created company.
     *
     * @OA\Post(
     *     path="/api/v1/companies",
     *     tags={"Companies"},
     *     summary="Create a new company",
     *     description="Create a new company profile (company admin only)",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "industry", "size", "location", "description"},
     *             @OA\Property(property="name", type="string", example="Tech Corp Inc"),
     *             @OA\Property(property="industry", type="string", example="Technology"),
     *             @OA\Property(property="size", type="string", enum={"startup", "small", "medium", "large", "enterprise"}, example="medium"),
     *             @OA\Property(property="location", type="string", example="New York, NY"),
     *             @OA\Property(property="description", type="string", example="Leading technology company...")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Company created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Company created successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/Company")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthenticated"))
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized - Company admin role required",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthorized"))
     *     )
     * )
     */
    public function store(CreateCompanyRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $data['user_id'] = $request->user()->id;

            $dto = CreateCompanyDTO::fromArray($data);
            $company = $this->companyService->createCompany($dto);

            return $this->created(
                new CompanyResource($company),
                'Company created successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to create company', $e->getMessage());
        }
    }

    /**
     * Display the specified company.
     *
     * @OA\Get(
     *     path="/api/v1/companies/{id}",
     *     tags={"Companies"},
     *     summary="Get company details",
     *     description="Retrieve detailed information about a specific company",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Company ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Company retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Company retrieved successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/Company")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Company not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Company not found"))
     *     )
     * )
     */
    public function show(int $id): JsonResponse
    {
        try {
            $company = $this->companyService->getCompanyById($id);

            if (!$company) {
                return $this->notFound('Company');
            }

            return $this->success(
                new CompanyResource($company),
                'Company retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve company', $e->getMessage());
        }
    }

    /**
     * Update the specified company.
     *
     * @OA\Put(
     *     path="/api/v1/companies/{id}",
     *     tags={"Companies"},
     *     summary="Update company",
     *     description="Update company information (company admin only)",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Company ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string", example="Tech Corp Inc"),
     *             @OA\Property(property="industry", type="string", example="Technology"),
     *             @OA\Property(property="size", type="string", enum={"startup", "small", "medium", "large", "enterprise"}, example="large"),
     *             @OA\Property(property="location", type="string", example="San Francisco, CA"),
     *             @OA\Property(property="description", type="string", example="Updated company description...")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Company updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Company updated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/Company")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthenticated"))
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Company not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Company not found"))
     *     )
     * )
     */
    public function update(UpdateCompanyRequest $request, int $id): JsonResponse
    {
        try {
            $dto = UpdateCompanyDTO::fromArray($request->validated());
            $company = $this->companyService->updateCompany($id, $dto);

            if (!$company) {
                return $this->notFound('Company');
            }

            return $this->success(
                new CompanyResource($company),
                'Company updated successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to update company', $e->getMessage());
        }
    }

    /**
     * Remove the specified company.
     *
     * @OA\Delete(
     *     path="/api/v1/companies/{id}",
     *     tags={"Companies"},
     *     summary="Delete company",
     *     description="Delete company (company admin only)",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Company ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Company deleted successfully",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Company deleted successfully"))
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthenticated"))
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Company not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Company not found"))
     *     )
     * )
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $deleted = $this->companyService->deleteCompany($id);

            if (!$deleted) {
                return $this->notFound('Company');
            }

            return $this->noContent('Company deleted successfully');

        } catch (\Exception $e) {
            return $this->serverError('Failed to delete company', $e->getMessage());
        }
    }

    /**
     * Show the authenticated user's company.
     *
     * @OA\Get(
     *     path="/api/v1/me/company",
     *     tags={"User Profile"},
     *     summary="Get my company",
     *     description="Retrieve the authenticated user's company profile",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Company retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Company retrieved successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/Company")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Company not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Company not found"))
     *     )
     * )
     */
    public function showMyCompany(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $company = $user->company;

            if (!$company) {
                return $this->notFound('Company');
            }

            return $this->success(
                new CompanyResource($company),
                'Company retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve company', $e->getMessage());
        }
    }

    /**
     * Update the authenticated user's company.
     *
     * @OA\Put(
     *     path="/api/v1/me/company",
     *     tags={"User Profile"},
     *     summary="Update my company",
     *     description="Update the authenticated user's company profile",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string", example="Tech Corp Inc"),
     *             @OA\Property(property="industry", type="string", example="Technology"),
     *             @OA\Property(property="size", type="string", enum={"startup", "small", "medium", "large", "enterprise"}, example="large"),
     *             @OA\Property(property="location", type="string", example="San Francisco, CA"),
     *             @OA\Property(property="description", type="string", example="Updated company description...")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Company updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Company updated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/Company")
     *         )
     *     )
     * )
     */
    public function updateMyCompany(UpdateCompanyRequest $request): JsonResponse
    {
        try {
            $user = $request->user();
            $company = $user->company;

            if (!$company) {
                return $this->notFound('Company');
            }

            $dto = UpdateCompanyDTO::fromArray($request->validated());
            $updatedCompany = $this->companyService->updateCompany($company->id, $dto);

            return $this->success(
                new CompanyResource($updatedCompany),
                'Company updated successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to update company', $e->getMessage());
        }
    }

    /**
     * Delete the authenticated user's company.
     *
     * @OA\Delete(
     *     path="/api/v1/me/company",
     *     tags={"User Profile"},
     *     summary="Delete my company",
     *     description="Delete the authenticated user's company profile",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Company deleted successfully",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Company deleted successfully"))
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Company not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Company not found"))
     *     )
     * )
     */
    public function destroyMyCompany(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $company = $user->company;

            if (!$company) {
                return $this->notFound('Company');
            }

            $deleted = $this->companyService->deleteCompany($company->id);

            if (!$deleted) {
                return $this->notFound('Company');
            }

            return $this->noContent('Company deleted successfully');

        } catch (\Exception $e) {
            return $this->serverError('Failed to delete company', $e->getMessage());
        }
    }

    /**
     * Upload company logo.
     *
     * @OA\Post(
     *     path="/api/v1/me/company/upload-logo",
     *     tags={"Companies"},
     *     summary="Upload company logo",
     *     description="Upload logo for the authenticated company's profile",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(
     *                     property="logo",
     *                     type="string",
     *                     format="binary",
     *                     description="Logo file (JPG, PNG, SVG - max 2MB)"
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Logo uploaded successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Logo uploaded successfully"),
     *             @OA\Property(property="logo_path", type="string", example="logos/logo_123.jpg"),
     *             @OA\Property(property="logo_url", type="string", format="url", example="https://example.com/storage/logos/logo_123.jpg")
     *         )
     *     )
     * )
     */
    public function uploadLogo(Request $request): JsonResponse
    {
        $request->validate([
            'logo' => 'required|file|mimes:jpeg,jpg,png,svg|max:2048'
        ]);

        try {
            $user = $request->user();
            $company = $user->company;

            if (!$company) {
                return $this->notFound('Company profile');
            }

            $logoPath = $this->companyService->uploadLogo($company->id, $request->file('logo'));

            return $this->success(
                [
                    'logo_path' => $logoPath,
                    'logo_url' => asset('storage/' . $logoPath),
                ],
                'Logo uploaded successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to upload logo', $e->getMessage());
        }
    }

    /**
     * Upload cover photo.
     *
     * @OA\Post(
     *     path="/api/v1/companies/me/upload-cover-photo",
     *     tags={"Companies"},
     *     summary="Upload company cover photo",
     *     description="Upload cover photo for the authenticated company's profile",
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
            'cover_photo' => 'required|file|mimes:jpeg,jpg,png|max:5120'
        ]);

        try {
            $user = $request->user();
            $company = $user->company;

            if (!$company) {
                return $this->notFound('Company profile');
            }

            $photoPath = $this->companyService->uploadCoverPhoto($company->id, $request->file('cover_photo'));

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
     * Create HR user for the company.
     *
     * @OA\Post(
     *     path="/api/v1/me/company/hr-users",
     *     tags={"Companies", "HR Management"},
     *     summary="Create HR user for company",
     *     description="Create a new HR user for the authenticated company admin's company. Each company can only have one HR user. The HR user will have permissions to manage jobs, view applications, and access worker profiles.",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         description="HR user creation data",
     *         @OA\JsonContent(ref="#/components/schemas/CreateHRUserRequest")
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="HR user created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="HR user created successfully for your company"),
     *             @OA\Property(property="data", ref="#/components/schemas/User")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated - Valid JWT token required",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="message", type="string", example="Unauthenticated"),
     *                     @OA\Property(property="code", type="string", example="UNAUTHORIZED")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden - Company admin role required",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Only company admins can create HR users"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="message", type="string", example="Only company admins can create HR users"),
     *                     @OA\Property(property="code", type="string", example="FORBIDDEN")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Not Found - Company profile not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Company profile not found"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="message", type="string", example="Company profile not found"),
     *                     @OA\Property(property="code", type="string", example="NOT_FOUND")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error or business rule violation",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Your company already has an HR user. Each company can only have one HR user."),
     *             @OA\Property(
     *                 property="errors",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="message", type="string", example="Your company already has an HR user. Each company can only have one HR user."),
     *                     @OA\Property(property="code", type="string", example="HR_USER_EXISTS"),
     *                     @OA\Property(property="details", type="string", example="Company: Example Corp")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Failed to create HR user"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="message", type="string", example="Failed to create HR user"),
     *                     @OA\Property(property="code", type="string", example="SERVER_ERROR"),
     *                     @OA\Property(property="details", type="string", example="Database connection failed")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function createHRUser(CreateHRUserRequest $request): JsonResponse
    {
        try {
            $user = $request->user();
            $company = $user->company;

            if (!$company) {
                return $this->notFound('Company profile not found');
            }

            // Double-check if company already has an HR user
            $existingHRUser = \App\Models\User::where('company_id', $company->id)
                ->where('role', 'hr_company')
                ->first();

            if ($existingHRUser) {
                return $this->singleError(
                    'Your company already has an HR user. Each company can only have one HR user.',
                    'HR_USER_EXISTS',
                    'Company: ' . $company->name,
                    422
                );
            }

            $dto = CreateHRUserDTO::fromArray($request->validated(), $company->id);
            $hrUser = $this->authService->createHRUser($dto);

            return $this->created(
                new UserResource($hrUser),
                'HR user created successfully for your company'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to create HR user', $e->getMessage());
        }
    }

    /**
     * Get HR user for the authenticated company admin.
     *
     * @OA\Get(
     *     path="/api/v1/me/company/hr-users/{hrUser}",
     *     tags={"Companies", "HR Management"},
     *     summary="Get HR user details",
     *     description="Retrieve detailed information about the HR user belonging to the authenticated company admin's company",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="hrUser",
     *         in="path",
     *         description="HR User ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=24)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="HR user retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="HR user retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 ref="#/components/schemas/User"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated - Valid JWT token required",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="message", type="string", example="Unauthenticated"),
     *                     @OA\Property(property="code", type="string", example="UNAUTHORIZED")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden - Company admin role required",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Only company admins can view HR users"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="message", type="string", example="Only company admins can view HR users"),
     *                     @OA\Property(property="code", type="string", example="FORBIDDEN")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Not Found - HR user not found or doesn't belong to company",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="HR user not found or does not belong to your company"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="message", type="string", example="HR user not found or does not belong to your company"),
     *                     @OA\Property(property="code", type="string", example="NOT_FOUND")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Failed to retrieve HR user"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="message", type="string", example="Failed to retrieve HR user"),
     *                     @OA\Property(property="code", type="string", example="SERVER_ERROR"),
     *                     @OA\Property(property="details", type="string", example="Database connection failed")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function getHRUser(int $hrUserId): JsonResponse
    {
        try {
            $user = auth()->user();
            $company = $user->company;

            if (!$company) {
                return $this->notFound('Company profile not found');
            }

            // Get HR user belonging to the company
            $hrUser = \App\Models\User::where('id', $hrUserId)
                ->where('company_id', $company->id)
                ->where('role', 'hr_company')
                ->first();

            if (!$hrUser) {
                return $this->notFound('HR user not found or does not belong to your company');
            }

            return $this->success(
                new UserResource($hrUser),
                'HR user retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve HR user', $e->getMessage());
        }
    }

    /**
     * Update HR user for the authenticated company admin.
     *
     * @OA\Put(
     *     path="/api/v1/me/company/hr-users/{hrUser}",
     *     tags={"Companies", "HR Management"},
     *     summary="Update HR user details",
     *     description="Update HR user information (name, email, password) for the authenticated company admin's company. All fields are optional for partial updates.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="hrUser",
     *         in="path",
     *         description="HR User ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=24)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="HR user update data (all fields optional)",
     *         @OA\JsonContent(ref="#/components/schemas/UpdateHRUserRequest")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="HR user updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="HR user updated successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 ref="#/components/schemas/User"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated - Valid JWT token required",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="message", type="string", example="Unauthenticated"),
     *                     @OA\Property(property="code", type="string", example="UNAUTHORIZED")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden - Company admin role required",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Only company admins can update HR users"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="message", type="string", example="Only company admins can update HR users"),
     *                     @OA\Property(property="code", type="string", example="FORBIDDEN")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Not Found - HR user not found or doesn't belong to company",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="HR user not found or does not belong to your company"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="message", type="string", example="HR user not found or does not belong to your company"),
     *                     @OA\Property(property="code", type="string", example="NOT_FOUND")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="The given data was invalid"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="object",
     *                 @OA\Property(
     *                     property="email",
     *                     type="array",
     *                     @OA\Items(type="string", example="The email has already been taken.")
     *                 ),
     *                 @OA\Property(
     *                     property="password",
     *                     type="array",
     *                     @OA\Items(type="string", example="The password confirmation does not match.")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Failed to update HR user"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="message", type="string", example="Failed to update HR user"),
     *                     @OA\Property(property="code", type="string", example="SERVER_ERROR"),
     *                     @OA\Property(property="details", type="string", example="Database connection failed")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function updateHRUser(UpdateHRUserRequest $request, int $hrUserId): JsonResponse
    {
        try {
            $dto = UpdateHRUserDTO::fromArray($request->validated());
            $hrUser = $this->authService->updateHRUser($hrUserId, $dto);

            return $this->success(
                new UserResource($hrUser),
                'HR user updated successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to update HR user', $e->getMessage());
        }
    }

    /**
     * Delete HR user for the authenticated company admin.
     *
     * @OA\Delete(
     *     path="/api/v1/me/company/hr-users/{hrUser}",
     *     tags={"Companies", "HR Management"},
     *     summary="Delete HR user",
     *     description="Permanently delete the HR user belonging to the authenticated company admin's company. This action cannot be undone.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="hrUser",
     *         in="path",
     *         description="HR User ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=24)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="HR user deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="HR user deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated - Valid JWT token required",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="message", type="string", example="Unauthenticated"),
     *                     @OA\Property(property="code", type="string", example="UNAUTHORIZED")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden - Company admin role required",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Only company admins can delete HR users"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="message", type="string", example="Only company admins can delete HR users"),
     *                     @OA\Property(property="code", type="string", example="FORBIDDEN")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Not Found - HR user not found or doesn't belong to company",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="HR user not found or does not belong to your company"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="message", type="string", example="HR user not found or does not belong to your company"),
     *                     @OA\Property(property="code", type="string", example="NOT_FOUND")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Failed to delete HR user"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="message", type="string", example="Failed to delete HR user"),
     *                     @OA\Property(property="code", type="string", example="SERVER_ERROR"),
     *                     @OA\Property(property="details", type="string", example="Database connection failed")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function deleteHRUser(int $hrUserId): JsonResponse
    {
        try {
            $user = auth()->user();
            $company = $user->company;

            if (!$company) {
                return $this->notFound('Company profile not found');
            }

            // Verify HR user belongs to the company
            $hrUser = \App\Models\User::where('id', $hrUserId)
                ->where('company_id', $company->id)
                ->where('role', 'hr_company')
                ->first();

            if (!$hrUser) {
                return $this->notFound('HR user not found or does not belong to your company');
            }

            $this->authService->deleteHRUser($hrUserId);

            return $this->success(
                null,
                'HR user deleted successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to delete HR user', $e->getMessage());
        }
    }

    /**
     * Get jobs for a specific company.
     *
     * @OA\Get(
     *     path="/api/v1/companies/{id}/jobs",
     *     tags={"Companies"},
     *     summary="Get company jobs",
     *     description="Retrieve paginated list of jobs for a specific company",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Company ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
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
     *     @OA\Response(
     *         response=200,
     *         description="Company jobs retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Company jobs retrieved successfully"),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Job"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Company not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Company not found"))
     *     )
     * )
     */
    public function getCompanyJobs(Request $request, int $id): JsonResponse
    {
        try {
            // Verify company exists
            $company = $this->companyService->getCompanyById($id);

            if (!$company) {
                return $this->notFound('Company');
            }

            // Get pagination parameters
            $perPage = $request->get('per_page', 12);
            $perPage = min(max(1, $perPage), 100); // Limit to 100 items per page

            // Determine if the authenticated user is viewing their own company
            $authUser = auth('api')->user();
            $userCompanyId = $authUser?->company_id
                ?? $authUser?->company?->id
                ?? $authUser?->belongsToCompany?->id;
            $isCompanyUser = $authUser
                && $userCompanyId === $id
                && ($authUser->isCompanyAdmin() || $authUser->isHRCompany() || $authUser->isSuperAdmin());

            // Get jobs for the company
            $filters = ['company_id' => $id];

            // Only filter to active jobs for public requests.
            // Company users (or super admins viewing their own company) can see all statuses.
            $requestedStatus = $request->get('status');
            if ($isCompanyUser) {
                if ($requestedStatus && in_array($requestedStatus, JobStatus::values(), true)) {
                    $filters['status'] = $requestedStatus;
                }
            } else {
                $filters['status'] = JobStatus::ACTIVE->value;
            }
            $jobs = $this->jobRepository->getPaginatedJobs($filters, $perPage);

            return $this->success(
                JobResource::collection($jobs->items()),
                'Company jobs retrieved successfully',
                200,
                $this->createPaginationMetadata($jobs)
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve company jobs', $e->getMessage());
        }
    }

    /**
     * Get dashboard statistics for the authenticated user's company.
     *
     * @OA\Get(
     *     path="/api/v1/me/company/statistics",
     *     tags={"Companies", "Dashboard"},
     *     summary="Get company dashboard statistics",
     *     description="Retrieve dashboard statistics for the authenticated user's company including percentage changes and success rate",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Dashboard statistics retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Dashboard statistics retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="total_jobs", type="integer", example=25),
     *                 @OA\Property(property="jobs_change_percent", type="number", format="float", example=12.5),
     *                 @OA\Property(property="total_applications", type="integer", example=150),
     *                 @OA\Property(property="applications_change_percent", type="number", format="float", example=8.3),
     *                 @OA\Property(property="pending_applications", type="integer", example=15),
     *                 @OA\Property(property="success_rate", type="number", format="float", example=95.2),
     *                 @OA\Property(property="success_rate_performance", type="string", example="Excellent performance"),
     *                 @OA\Property(property="accepted_applications", type="integer", example=143),
     *                 @OA\Property(property="active_jobs", type="integer", example=20)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthenticated"))
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Company not found",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Company not found"))
     *     )
     * )
     */
    public function statistics(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $company = $user->company;

            if (!$company) {
                return $this->notFound('Company');
            }

            $statistics = $this->companyService->getDashboardStatistics($company->id);

            return $this->success(
                $statistics,
                'Dashboard statistics retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve dashboard statistics', $e->getMessage());
        }
    }
}