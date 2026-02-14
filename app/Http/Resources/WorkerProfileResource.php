<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Worker Profile Resource
 * 
 * Transforms WorkerProfile model into a structured JSON response.
 * Includes computed fields and privacy-aware data exposure.
 *
 * @OA\Schema(
 *     schema="WorkerProfile",
 *     title="WorkerProfile",
 *     description="Comprehensive worker profile model matching Bayt.com structure",
 *     @OA\Property(property="id", type="integer", format="int64", description="Profile ID", example=1),
 *     @OA\Property(property="user_id", type="integer", description="User ID", example=1),
 *     
 *     @OA\Property(property="first_name", type="string", description="First name", example="John"),
 *     @OA\Property(property="last_name", type="string", description="Last name", example="Doe"),
 *     @OA\Property(property="full_name", type="string", description="Full name", example="John Doe"),
 *     @OA\Property(property="birth_date", type="string", format="date", description="Birth date", example="1990-05-15"),
 *     @OA\Property(property="country_of_residence", type="string", description="Country of residence", example="United States"),
 *     @OA\Property(property="gender", type="string", enum={"male", "female"}, description="Gender", example="male"),
 *     @OA\Property(property="phone_number", type="string", description="Phone number", example="1234567890"),
 *     @OA\Property(property="phone_country_code", type="string", description="Phone country code", example="+1"),
 *     @OA\Property(property="formatted_phone", type="string", description="Formatted phone number", example="+1 1234567890"),
     *     @OA\Property(property="nationality", type="string", description="Worker nationality", example="American"),
     *     @OA\Property(property="profession", type="string", description="Worker profession", example="Software Engineer"),
     *     @OA\Property(property="profession_type", type="string", enum={"skilled", "unskilled"}, description="Profession classification: skilled or unskilled", example="skilled"),
     *     @OA\Property(property="worker_type", type="string", enum={"employee", "contractor", "freelancer", "consultant", "intern", "student"}, description="Worker type", example="employee"),
 *     
 *     @OA\Property(property="education_records", type="array", @OA\Items(
 *         @OA\Property(property="education_level", type="string", enum={"high_school", "diploma", "bachelor", "masters", "doctorate"}),
 *         @OA\Property(property="university", type="string", example="Harvard University"),
 *         @OA\Property(property="major", type="string", example="Computer Science"),
 *         @OA\Property(property="education_country", type="string", example="United States"),
 *         @OA\Property(property="graduation_date", type="string", format="date", example="2020-06-15")
 *     ), description="Education records array"),
 *     @OA\Property(property="education", type="string", description="Legacy education field", example="Bachelor's Degree"),
 *     
 *     @OA\Property(property="work_experiences", type="array", @OA\Items(
 *         @OA\Property(property="job_title", type="string", example="Software Engineer"),
 *         @OA\Property(property="company_name", type="string", example="Tech Corp"),
 *         @OA\Property(property="company_industry", type="string", example="Technology"),
 *         @OA\Property(property="job_location", type="string", example="United States"),
 *         @OA\Property(property="city", type="string", example="San Francisco"),
 *         @OA\Property(property="start_date", type="string", format="date", example="2020-01-01"),
 *         @OA\Property(property="is_current_job", type="boolean", example=false),
 *         @OA\Property(property="end_date", type="string", format="date", example="2022-12-31"),
 *         @OA\Property(property="description", type="string", example="Developed web applications using Laravel")
 *     ), description="Work experience records array"),
 *     @OA\Property(property="experience", type="integer", description="Legacy years of experience", example=5),
 *     @OA\Property(property="experience_level", type="string", enum={"entry", "junior", "mid", "senior", "lead", "executive"}, description="Experience level", example="senior"),
 *     
 *     @OA\Property(property="desired_professional_level", type="string", enum={"entry", "junior", "mid_level", "senior", "lead", "executive"}, description="Desired professional level", example="mid_level"),
 *     @OA\Property(property="desired_job_titles", type="array", @OA\Items(type="string"), description="Desired job titles", example={"Software Engineer", "Full Stack Developer"}),
 *     @OA\Property(property="desired_countries", type="array", @OA\Items(type="string"), description="Desired countries", example={"United States", "Canada"}),
 *     @OA\Property(property="desired_work_type", type="string", enum={"full_time", "part_time", "contract", "freelance", "internship", "remote"}, description="Desired work type", example="full_time"),
 *     @OA\Property(property="expected_salary", type="string", description="Expected salary range", example="$80,000 - $100,000 per year"),
 *     
 *     @OA\Property(property="skills", type="array", @OA\Items(type="string"), description="List of skills", example={"PHP", "Laravel", "JavaScript", "MySQL"}),
 *     @OA\Property(property="interests", type="array", @OA\Items(type="string"), description="List of interests", example={"Web Development", "AI", "Startups"}),
 *     @OA\Property(property="languages", type="array", @OA\Items(type="string"), description="Languages spoken", example={"English", "Arabic", "French"}),
 *     
 *     @OA\Property(property="bio", type="string", description="Worker bio", example="Passionate software developer with 5 years of experience"),
 *     
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Creation timestamp"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Last update timestamp"),
 *     @OA\Property(property="has_cv", type="boolean", description="Whether worker has uploaded CV", example=true),
 *     @OA\Property(property="cv_path", type="string", description="CV file path (privacy aware)", example="cvs/worker-cv.pdf"),
 *     @OA\Property(property="cv_url", type="string", format="url", description="CV download URL (privacy aware)", example="https://example.com/storage/cvs/worker-cv.pdf"),
 *     @OA\Property(property="profile_photo_url", type="string", format="url", description="Profile photo URL", example="https://example.com/storage/profile-photos/worker-photo.jpg"),
 *     @OA\Property(property="cover_photo_url", type="string", format="url", description="Cover photo URL", example="https://example.com/storage/cover-photos/worker-cover.jpg")
 * )
 */
class WorkerProfileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            
            // Personal Information
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name ?? trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? '')) ?: $this->user?->name,
            'birth_date' => $this->birth_date?->format('Y-m-d'),
            'country_of_residence' => $this->getCountryLabel($this->country_of_residence),
            'gender' => $this->gender,
            'phone_number' => $this->phone_number,
            'phone_country_code' => $this->phone_country_code,
            'formatted_phone' => $this->formatted_phone,
            'nationality' => $this->getCountryLabel($this->nationality),
            'profession' => $this->getProfessionLabel($this->profession),
            'profession_type' => $this->profession_type, // 'skilled' or 'unskilled'
            'worker_type' => $this->worker_type?->getDisplayName() ?? $this->worker_type,
            'has_driver_license' => $this->has_driver_license,
            'show_to_companies' => $this->show_to_companies ?? true,
            
            // Education Records
            'education_records' => $this->education_records ?? [],
            'education' => $this->education, // Legacy field for backward compatibility
            
            // Work Experience
            'work_experiences' => $this->work_experiences ?? [],
            'experience' => $this->experience,
            'experience_level' => $this->experience_level,
            
            // Skills and Interests
            'skills' => $this->skills ?? [],
            'interests' => $this->interests ?? [],
            'languages' => $this->getLanguageLabels($this->languages ?? []),
            
            // Job Preferences
            'desired_professional_level' => $this->desired_professional_level,
            'desired_job_titles' => $this->desired_job_titles ?? [],
            'desired_countries' => $this->desired_countries ?? [],
            'desired_work_type' => $this->desired_work_type,
            'expected_salary' => $this->expected_salary,
            
            // Additional Information
            'bio' => $this->bio,
            
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
            
            // CV information (privacy-aware)
            'has_cv' => !empty($this->cv_path),
            'cv_path' => $this->cv_path, // Always include cv_path field
            'cv_url' => $this->cv_path ? asset('storage/' . $this->cv_path) : null, // Always include cv_url field
            
            // Photo URLs - always return if path exists, Laravel asset() will handle 404s
            'profile_photo_url' => $this->profile_photo_path ? asset('storage/' . $this->profile_photo_path) : null,
            'profile_photo_path' => $this->profile_photo_path,
            'cover_photo_url' => $this->when(
                $this->cover_photo_path && \Storage::disk('public')->exists($this->cover_photo_path),
                asset('storage/' . $this->cover_photo_path)
            ),
            
            // User relationship
            'user' => $this->when(
                $this->relationLoaded('user'),
                new UserResource($this->user)
            ),
            
            // Subscription status
            'has_active_subscription' => $this->has_active_subscription ?? false,
            'subscription_status' => $this->when(
                $this->relationLoaded('user') && $this->user?->relationLoaded('activeSubscription'),
                $this->user?->activeSubscription ? 'active' : 'inactive'
            ),
            'subscription_plan_name' => $this->subscription_plan_name,
            'subscription_plan_slug' => $this->subscription_plan_slug,
            'subscription_priority_order' => $this->subscription_priority_order,
            'subscription_tier' => $this->getSubscriptionTier(),
            
            // Application statistics (only for own profile or admin)
            'applications_summary' => $this->when(
                $this->isOwnProfile($request) || $request->user()?->isAdmin(),
                function () {
                    return [
                        'total_applications' => $this->applications()->count(),
                        'pending_applications' => $this->applications()->where('status', 'applied')->count(),
                        'under_review' => $this->applications()->where('status', 'under_review')->count(),
                        'accepted_applications' => $this->applications()->where('status', 'accepted')->count(),
                        'rejected_applications' => $this->applications()->where('status', 'rejected')->count(),
                    ];
                }
            ),
            
            // Recent applications (only for own profile)
            'recent_applications' => $this->when(
                $this->isOwnProfile($request) && $this->relationLoaded('applications'),
                ApplicationResource::collection(
                    $this->applications()->with('job.company')->latest()->take(5)->get()
                )
            ),
            
            // Skills analysis
            'skills_analysis' => $this->when(
                !empty($this->skills),
                [
                    'skills_count' => count($this->skills ?? []),
                    'top_skills' => array_slice($this->skills ?? [], 0, 5),
                    'has_technical_skills' => $this->hasTechnicalSkills(),
                ]
            ),
        ];
    }

    /**
     * Check if this is the authenticated user's own profile.
     */
    private function isOwnProfile(Request $request): bool
    {
        return $request->user()?->id === $this->user_id;
    }

    /**
     * Check if the worker has technical skills.
     */
    private function hasTechnicalSkills(): bool
    {
        $technicalKeywords = [
            'programming', 'coding', 'development', 'software', 'web', 'mobile',
            'javascript', 'python', 'php', 'java', 'react', 'vue', 'angular',
            'database', 'sql', 'mysql', 'postgresql', 'mongodb', 'redis',
            'aws', 'docker', 'kubernetes', 'git', 'api', 'rest', 'graphql'
        ];

        $skills = array_map('strtolower', $this->skills ?? []);
        
        foreach ($technicalKeywords as $keyword) {
            foreach ($skills as $skill) {
                if (str_contains($skill, $keyword)) {
                    return true;
                }
            }
        }
        
        return false;
    }

    /**
     * Convert language indices/values to their display names.
     */
    private function getLanguageLabels(array $languages): array
    {
        if (empty($languages)) {
            return [];
        }

        $languageOptions = \App\Enums\Language::getOptions();
        $languageMap = array_column($languageOptions, 'label', 'value');
        
        $convertedLanguages = [];
        foreach ($languages as $language) {
            if (is_numeric($language)) {
                // Handle numeric indices - convert to enum value
                $languageValues = \App\Enums\Language::values();
                if (isset($languageValues[$language])) {
                    $enumValue = $languageValues[$language];
                    $convertedLanguages[] = $languageMap[$enumValue] ?? $enumValue;
                }
            } else {
                // Handle string values - convert to display name
                $convertedLanguages[] = $languageMap[$language] ?? $language;
            }
        }
        
        return $convertedLanguages;
    }

    /**
     * Get additional data that should be returned with the resource array.
     *
     * @return array<string, mixed>
     */
    public function with(Request $request): array
    {
        return [
            'meta' => [
                'profile_completeness' => $this->calculateProfileCompleteness(),
                'last_updated' => $this->updated_at->diffForHumans(),
            ],
        ];
    }

    /**
     * Calculate profile completeness percentage.
     */
    private function calculateProfileCompleteness(): int
    {
        $fields = [
            // Personal Information (check profile first, then user - profile is what we return)
            'first_name' => !empty($this->first_name) || !empty($this->user?->first_name),
            'last_name' => !empty($this->last_name) || !empty($this->user?->last_name),
            'birth_date' => !empty($this->birth_date),
            'country_of_residence' => !empty($this->country_of_residence),
            'gender' => !empty($this->gender),
            'phone_number' => !empty($this->phone_number),
            'nationality' => !empty($this->nationality),
            'worker_type' => !empty($this->worker_type),
            
            // Education
            'education_records' => !empty($this->education_records),
            
            // Work Experience
            'work_experiences' => !empty($this->work_experiences),
            
            // Job Preferences
            'desired_professional_level' => !empty($this->desired_professional_level),
            'desired_job_titles' => !empty($this->desired_job_titles),
            'desired_countries' => !empty($this->desired_countries),
            'desired_work_type' => !empty($this->desired_work_type),
            'expected_salary' => !empty($this->expected_salary),
            
            // Skills and Additional Info
            'skills' => !empty($this->skills),
            'cv' => !empty($this->cv_path),
        ];

        $completedFields = array_filter($fields);
        return round((count($completedFields) / count($fields)) * 100);
    }

    /**
     * Get human-readable country label from string value
     */
    private function getCountryLabel(?string $countryValue): ?string
    {
        if (!$countryValue) {
            return null;
        }

        // If it's already a human-readable label, return as-is
        $countries = \App\Enums\Country::getOptions();
        foreach ($countries as $country) {
            if ($country['label'] === $countryValue) {
                return $countryValue; // Already human-readable
            }
            if ($country['value'] === $countryValue) {
                return $country['label']; // Convert from enum value to label
            }
        }

        // If no match found, return the original value
        return $countryValue;
    }

    /**
     * Get the human-readable label for a profession value.
     */
    private function getProfessionLabel(?string $professionValue): ?string
    {
        if (!$professionValue) {
            return null;
        }

        // Check skilled professionals first
        $skilledProfessions = \App\Enums\SkilledProfessional::getOptions();
        foreach ($skilledProfessions as $profession) {
            if ($profession['value'] === $professionValue) {
                return $profession['label'];
            }
        }

        // Check unskilled workers
        $unskilledWorkers = \App\Enums\UnskilledWorker::getOptions();
        foreach ($unskilledWorkers as $worker) {
            if ($worker['value'] === $professionValue) {
                return $worker['label'];
            }
        }

        // If no match found, return the original value
        return $professionValue;
    }

    /**
     * Get the subscription tier based on priority order.
     */
    private function getSubscriptionTier(): ?string
    {
        if (!$this->has_active_subscription) {
            return null;
        }

        $priorityOrder = $this->subscription_priority_order;
        
        return match ($priorityOrder) {
            100 => 'platinum',
            50 => 'gold',
            default => 'basic'
        };
    }
}
