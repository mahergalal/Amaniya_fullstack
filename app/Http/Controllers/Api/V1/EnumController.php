<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\HasApiResponse;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\JobType;
use App\Enums\JobStatus;
use App\Enums\ApplicationStatus;
use App\Enums\CompanySize;
use App\Enums\Gender;
use App\Enums\EducationLevel;
use App\Enums\ProfessionalLevel;
use App\Enums\NotificationType;
use App\Enums\Language;
use App\Enums\SkilledProfessional;
use App\Enums\UnskilledWorker;
use App\Enums\Country;
use App\Enums\Nationality;
use Illuminate\Http\JsonResponse;

/**
 * @OA\Tag(
 *     name="Enums",
 *     description="API endpoints for retrieving system enums and their values"
 * )
 */
class EnumController extends Controller
{
    use HasApiResponse;

    /**
     * @OA\Get(
     *     path="/api/v1/enums",
     *     summary="Get all system enums",
     *     description="Retrieve all available enum values for the system including roles, job types, statuses, etc.",
     *     tags={"Enums"},
     *     @OA\Response(
     *         response=200,
     *         description="Successfully retrieved all enums",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Enums retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="user_roles",
     *                     type="array",
     *                     @OA\Items(ref="#/components/schemas/UserRoleOption")
     *                 ),
     *                 @OA\Property(
     *                     property="job_types",
     *                     type="array",
     *                     @OA\Items(ref="#/components/schemas/JobTypeOption")
     *                 ),
     *                 @OA\Property(
     *                     property="job_statuses",
     *                     type="array",
     *                     @OA\Items(ref="#/components/schemas/JobStatusOption")
     *                 ),
     *                 @OA\Property(
     *                     property="application_statuses",
     *                     type="array",
     *                     @OA\Items(ref="#/components/schemas/ApplicationStatusOption")
     *                 ),
     *                 @OA\Property(
     *                     property="company_sizes",
     *                     type="array",
     *                     @OA\Items(ref="#/components/schemas/CompanySizeOption")
     *                 ),
     *                 @OA\Property(
     *                     property="genders",
     *                     type="array",
     *                     @OA\Items(ref="#/components/schemas/GenderOption")
     *                 ),
     *                 @OA\Property(
     *                     property="education_levels",
     *                     type="array",
     *                     @OA\Items(ref="#/components/schemas/EducationLevelOption")
     *                 ),
     *                 @OA\Property(
     *                     property="professional_levels",
     *                     type="array",
     *                     @OA\Items(ref="#/components/schemas/ProfessionalLevelOption")
     *                 ),
     *                 @OA\Property(
     *                     property="notification_types",
     *                     type="array",
     *                     @OA\Items(ref="#/components/schemas/NotificationTypeOption")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function index(): JsonResponse
    {
        $enums = [
            'user_roles' => $this->formatEnumOptions(UserRole::cases()),
            'user_statuses' => $this->formatEnumOptions(UserStatus::cases()),
            'job_types' => $this->formatEnumOptions(JobType::cases()),
            'job_statuses' => $this->formatEnumOptions(JobStatus::cases()),
            'application_statuses' => $this->formatEnumOptions(ApplicationStatus::cases()),
            'company_sizes' => $this->formatEnumOptions(CompanySize::cases()),
            'genders' => $this->formatEnumOptions(Gender::cases()),
            'education_levels' => $this->formatEnumOptions(EducationLevel::cases()),
            'professional_levels' => $this->formatEnumOptions(ProfessionalLevel::cases()),
            'professions' => $this->getCombinedProfessions(),
            'skilled_professionals' => $this->formatEnumOptions(SkilledProfessional::cases()),
            'unskilled_workers' => $this->formatEnumOptions(UnskilledWorker::cases()),
            'notification_types' => $this->formatEnumOptions(NotificationType::cases()),
            'languages' => $this->formatEnumOptions(Language::cases()),
            'countries' => $this->formatEnumOptions(Country::cases()),
            'nationalities' => $this->formatEnumOptions(Nationality::cases()),
        ];

        return $this->success($enums, 'Enums retrieved successfully');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/enums/user-roles",
     *     summary="Get user roles enum",
     *     description="Retrieve all available user roles",
     *     tags={"Enums"},
     *     @OA\Response(
     *         response=200,
     *         description="Successfully retrieved user roles",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="User roles retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/UserRoleOption")
     *             )
     *         )
     *     )
     * )
     */
    public function userRoles(): JsonResponse
    {
        return $this->success($this->formatEnumOptions(UserRole::cases()), 'User roles retrieved successfully');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/enums/user-statuses",
     *     summary="Get user statuses enum",
     *     description="Retrieve all available user statuses",
     *     tags={"Enums"},
     *     @OA\Response(
     *         response=200,
     *         description="Successfully retrieved user statuses",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="User statuses retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/UserStatusOption")
     *             )
     *         )
     *     )
     * )
     */
    public function userStatuses(): JsonResponse
    {
        return $this->success($this->formatEnumOptions(UserStatus::cases()), 'User statuses retrieved successfully');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/enums/job-types",
     *     summary="Get job types enum",
     *     description="Retrieve all available job types",
     *     tags={"Enums"},
     *     @OA\Response(
     *         response=200,
     *         description="Successfully retrieved job types",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Job types retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/JobTypeOption")
     *             )
     *         )
     *     )
     * )
     */
    public function jobTypes(): JsonResponse
    {
        return $this->success($this->formatEnumOptions(JobType::cases()), 'Job types retrieved successfully');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/enums/job-statuses",
     *     summary="Get job statuses enum",
     *     description="Retrieve all available job statuses",
     *     tags={"Enums"},
     *     @OA\Response(
     *         response=200,
     *         description="Successfully retrieved job statuses",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Job statuses retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/JobStatusOption")
     *             )
     *         )
     *     )
     * )
     */
    public function jobStatuses(): JsonResponse
    {
        return $this->success($this->formatEnumOptions(JobStatus::cases()), 'Job statuses retrieved successfully');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/enums/application-statuses",
     *     summary="Get application statuses enum",
     *     description="Retrieve all available application statuses",
     *     tags={"Enums"},
     *     @OA\Response(
     *         response=200,
     *         description="Successfully retrieved application statuses",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Application statuses retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/ApplicationStatusOption")
     *             )
     *         )
     *     )
     * )
     */
    public function applicationStatuses(): JsonResponse
    {
        return $this->success($this->formatEnumOptions(ApplicationStatus::cases()), 'Application statuses retrieved successfully');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/enums/company-sizes",
     *     summary="Get company sizes enum",
     *     description="Retrieve all available company sizes",
     *     tags={"Enums"},
     *     @OA\Response(
     *         response=200,
     *         description="Successfully retrieved company sizes",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Company sizes retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/CompanySizeOption")
     *             )
     *         )
     *     )
     * )
     */
    public function companySizes(): JsonResponse
    {
        return $this->success($this->formatEnumOptions(CompanySize::cases()), 'Company sizes retrieved successfully');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/enums/genders",
     *     summary="Get genders enum",
     *     description="Retrieve all available genders",
     *     tags={"Enums"},
     *     @OA\Response(
     *         response=200,
     *         description="Successfully retrieved genders",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Genders retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/GenderOption")
     *             )
     *         )
     *     )
     * )
     */
    public function genders(): JsonResponse
    {
        return $this->success($this->formatEnumOptions(Gender::cases()), 'Genders retrieved successfully');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/enums/education-levels",
     *     summary="Get education levels enum",
     *     description="Retrieve all available education levels",
     *     tags={"Enums"},
     *     @OA\Response(
     *         response=200,
     *         description="Successfully retrieved education levels",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Education levels retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/EducationLevelOption")
     *             )
     *         )
     *     )
     * )
     */
    public function educationLevels(): JsonResponse
    {
        return $this->success($this->formatEnumOptions(EducationLevel::cases()), 'Education levels retrieved successfully');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/enums/professional-levels",
     *     summary="Get professional levels enum",
     *     description="Retrieve all available professional levels",
     *     tags={"Enums"},
     *     @OA\Response(
     *         response=200,
     *         description="Successfully retrieved professional levels",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Professional levels retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/ProfessionalLevelOption")
     *             )
     *         )
     *     )
     * )
     */
    public function professionalLevels(): JsonResponse
    {
        return $this->success($this->formatEnumOptions(ProfessionalLevel::cases()), 'Professional levels retrieved successfully');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/enums/notification-types",
     *     summary="Get notification types enum",
     *     description="Retrieve all available notification types",
     *     tags={"Enums"},
     *     @OA\Response(
     *         response=200,
     *         description="Successfully retrieved notification types",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Notification types retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/NotificationTypeOption")
     *             )
     *         )
     *     )
     * )
     */
    public function notificationTypes(): JsonResponse
    {
        return $this->success($this->formatEnumOptions(NotificationType::cases()), 'Notification types retrieved successfully');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/enums/languages",
     *     summary="Get languages enum",
     *     description="Retrieve all available languages",
     *     tags={"Enums"},
     *     @OA\Response(
     *         response=200,
     *         description="Successfully retrieved languages",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Languages retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/LanguageOption")
     *             )
     *         )
     *     )
     * )
     */
    public function languages(): JsonResponse
    {
        return $this->success($this->formatEnumOptions(Language::cases()), 'Languages retrieved successfully');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/enums/skilled-professionals",
     *     summary="Get skilled professionals enum",
     *     description="Retrieve all available skilled professional occupations",
     *     tags={"Enums"},
     *     @OA\Response(
     *         response=200,
     *         description="Successfully retrieved skilled professionals",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Skilled professionals retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/SkilledProfessionalOption")
     *             )
     *         )
     *     )
     * )
     */
    public function skilledProfessionals(): JsonResponse
    {
        return $this->success($this->formatEnumOptions(SkilledProfessional::cases()), 'Skilled professionals retrieved successfully');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/enums/unskilled-workers",
     *     summary="Get unskilled workers enum",
     *     description="Retrieve all available unskilled worker occupations",
     *     tags={"Enums"},
     *     @OA\Response(
     *         response=200,
     *         description="Successfully retrieved unskilled workers",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Unskilled workers retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/UnskilledWorkerOption")
     *             )
     *         )
     *     )
     * )
     */
    public function unskilledWorkers(): JsonResponse
    {
        return $this->success($this->formatEnumOptions(UnskilledWorker::cases()), 'Unskilled workers retrieved successfully');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/enums/countries",
     *     summary="Get all countries enum",
     *     description="Retrieve all available countries for nationality and residence",
     *     tags={"Enums"},
     *     @OA\Response(
     *         response=200,
     *         description="Successfully retrieved all countries",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="All countries retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="value", type="string", example="uae"),
     *                     @OA\Property(property="label", type="string", example="United Arab Emirates")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function countries(): JsonResponse
    {
        return $this->success($this->formatEnumOptions(Country::cases()), 'All countries retrieved successfully');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/enums/nationalities",
     *     summary="Get all nationalities enum",
     *     description="Retrieve all available nationalities",
     *     tags={"Enums"},
     *     @OA\Response(
     *         response=200,
     *         description="Successfully retrieved all nationalities",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="All nationalities retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="value", type="string", example="saudi"),
     *                     @OA\Property(property="label", type="string", example="Saudi")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function nationalities(): JsonResponse
    {
        return $this->success($this->formatEnumOptions(Nationality::cases()), 'All nationalities retrieved successfully');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/enums/professions",
     *     summary="Get all professions enum",
     *     description="Retrieve all available professions (both skilled and unskilled) in a unified list",
     *     tags={"Enums"},
     *     @OA\Response(
     *         response=200,
     *         description="Successfully retrieved all professions",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="All professions retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/ProfessionOption")
     *             )
     *         )
     *     )
     * )
     */
    public function professions(): JsonResponse
    {
        return $this->success($this->getCombinedProfessions(), 'All professions retrieved successfully');
    }

    /**
     * Validate profession using AI
     * 
     * @OA\Post(
     *     path="/api/v1/enums/validate-profession",
     *     summary="Validate profession",
     *     description="Validate if the entered text is a valid profession and check spelling",
     *     tags={"Enums"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"profession"},
     *             @OA\Property(property="profession", type="string", example="Software Engineer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Profession validation result",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="is_valid", type="boolean", example=true),
     *                 @OA\Property(property="is_profession", type="boolean", example=true),
     *                 @OA\Property(property="corrected", type="string", nullable=true, example="Software Engineer"),
     *                 @OA\Property(property="message", type="string", nullable=true)
     *             )
     *         )
     *     )
     * )
     */
    public function validateProfession(\Illuminate\Http\Request $request): JsonResponse
    {
        $request->validate([
            'profession' => 'required|string|max:255'
        ]);

        try {
            $profession = $request->input('profession');
            $validationService = app(\App\Application\Services\ProfessionValidationService::class);
            $result = $validationService->validateProfession($profession);

            return $this->success($result, 'Profession validation completed');
        } catch (\Exception $e) {
            \Log::error('Profession validation failed', [
                'profession' => $request->input('profession'),
                'error' => $e->getMessage()
            ]);
            
            // Return a safe default response
            return $this->success([
                'is_valid' => true,
                'is_profession' => true,
                'corrected' => null,
                'message' => null
            ], 'Profession validation completed');
        }
    }

    /**
     * Get combined professions from both skilled and unskilled workers.
     */
    private function getCombinedProfessions(): array
    {
        $skilledProfessionals = $this->formatEnumOptions(SkilledProfessional::cases());
        $unskilledWorkers = $this->formatEnumOptions(UnskilledWorker::cases());
        
        // Combine both arrays
        $allProfessions = array_merge($skilledProfessionals, $unskilledWorkers);
        
        // Sort alphabetically by label for better user experience
        usort($allProfessions, function($a, $b) {
            return strcmp($a['label'], $b['label']);
        });
        
        return $allProfessions;
    }

    /**
     * Format enum cases into a consistent array structure.
     */
    private function formatEnumOptions(array $cases): array
    {
        return array_map(function ($case) {
            $option = [
                'value' => $case->value,
                'label' => $case->getDisplayName(),
                'description' => $case->getDescription(),
            ];

            // Add specific properties for certain enums
            if (method_exists($case, 'getExperienceRange')) {
                $option['experience_range'] = $case->getExperienceRange();
            }

            if (method_exists($case, 'getEmployeeRange')) {
                $option['employee_range'] = $case->getEmployeeRange();
            }

            if (method_exists($case, 'getLevelOrder')) {
                $option['order'] = $case->getLevelOrder();
            }

            if (method_exists($case, 'getPriority')) {
                $option['priority'] = $case->getPriority();
            }

            return $option;
        }, $cases);
    }
}
