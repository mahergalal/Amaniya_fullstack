<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Application Resource
 * 
 * Transforms Application model into a structured JSON response.
 * Includes status information and related job/worker data.
 *
 * @OA\Schema(
 *     schema="Application",
 *     title="Application",
 *     description="Job application model",
 *     @OA\Property(property="id", type="integer", format="int64", description="Application ID", example=1),
 *     @OA\Property(property="job_id", type="integer", description="Job ID", example=1),
 *     @OA\Property(property="worker_id", type="integer", description="Worker ID", example=1),
 *     @OA\Property(property="status", type="string", enum={"applied", "under_review", "accepted", "rejected"}, description="Application status", example="applied"),
 *     @OA\Property(property="formatted_status", type="string", description="Human readable status", example="Applied"),
 *     @OA\Property(property="status_color", type="string", description="Status color for UI", example="#007bff"),
 *     @OA\Property(property="cover_letter", type="string", description="Cover letter text", example="I am interested in this position..."),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Application submission time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Last update time"),
 *     @OA\Property(property="is_pending", type="boolean", description="Whether application is pending", example=true),
 *     @OA\Property(property="is_under_review", type="boolean", description="Whether application is under review", example=false),
 *     @OA\Property(property="is_accepted", type="boolean", description="Whether application is accepted", example=false),
 *     @OA\Property(property="is_rejected", type="boolean", description="Whether application is rejected", example=false),
 *     @OA\Property(property="applied_ago", type="string", description="Human readable time since applied", example="2 hours ago"),
 *     @OA\Property(property="days_since_applied", type="integer", description="Days since application", example=2),
 *     @OA\Property(property="last_updated_ago", type="string", description="Human readable time since last update", example="1 hour ago")
 * )
 */
class ApplicationResource extends JsonResource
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
            'job_id' => $this->job_id,
            'worker_id' => $this->worker_id,
            'status' => $this->status,
            'formatted_status' => $this->formatted_status,
            'status_color' => $this->status_color,
            'cover_letter' => $this->when(
                $this->canViewCoverLetter($request),
                $this->cover_letter
            ),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
            
            // Job information (simplified to avoid performance issues)
            'job' => $this->when(
                $this->relationLoaded('job') && $this->job,
                function () {
                    return [
                        'id' => $this->job->id,
                        'title' => $this->job->title,
                        'company_id' => $this->job->company_id,
                    ];
                }
            ),
            
            // Worker information (simplified to avoid performance issues)
            'worker' => $this->when(
                $this->relationLoaded('worker') && $this->worker && $this->canViewWorkerInfo($request),
                function () {
                    return [
                        'id' => $this->worker->id,
                        'name' => $this->worker->name,
                        'email' => $this->worker->email,
                        'profile_photo_path' => $this->worker->avatar,
                    ];
                }
            ),

            // Worker profile information
            'worker_profile' => $this->when(
                $this->relationLoaded('workerProfile') && $this->workerProfile && $this->canViewWorkerInfo($request),
                function () use ($request) {
                    \Log::info('ApplicationResource::worker_profile - Including worker profile', [
                        'application_id' => $this->id,
                        'worker_id' => $this->worker_id,
                        'relation_loaded' => $this->relationLoaded('workerProfile'),
                        'has_worker_profile' => !!$this->workerProfile,
                        'can_view_worker_info' => $this->canViewWorkerInfo($request)
                    ]);
                    return [
                        'id' => $this->workerProfile->id,
                        'user_id' => $this->workerProfile->user_id,
                        'first_name' => $this->workerProfile->first_name,
                        'last_name' => $this->workerProfile->last_name,
                        'full_name' => $this->workerProfile->full_name,
                        'birth_date' => $this->workerProfile->birth_date?->format('Y-m-d'),
                        'country_of_residence' => $this->workerProfile->country_of_residence,
                        'gender' => $this->workerProfile->gender?->value,
                        'phone_number' => $this->workerProfile->phone_number,
                        'phone_country_code' => $this->workerProfile->phone_country_code,
                        'formatted_phone' => $this->workerProfile->formatted_phone,
                        'nationality' => $this->workerProfile->nationality,
                        'profession' => $this->workerProfile->profession,
                        'worker_type' => $this->workerProfile->worker_type?->value,
                        'education' => $this->workerProfile->education,
                        'highest_education' => $this->workerProfile->highest_education,
                        'course' => $this->workerProfile->course,
                        'specialization' => $this->workerProfile->specialization,
                        'institute_location' => $this->workerProfile->institute_location,
                        'experience' => $this->workerProfile->experience,
                        'experience_level' => $this->workerProfile->experience_level,
                        'skills' => $this->workerProfile->skills,
                        'keyskills' => $this->workerProfile->keyskills,
                        'interests' => $this->workerProfile->interests,
                        'languages' => $this->workerProfile->languages,
                        'desired_professional_level' => $this->workerProfile->desired_professional_level?->value,
                        'desired_job_titles' => $this->workerProfile->desired_job_titles,
                        'desired_countries' => $this->workerProfile->desired_countries,
                        'desired_work_type' => $this->workerProfile->desired_work_type,
                        'expected_salary' => $this->workerProfile->expected_salary,
                        'bio' => $this->workerProfile->bio,
                        'cv_path' => $this->workerProfile->cv_path,
                        'profile_photo_path' => $this->workerProfile->profile_photo_path,
                        'profile_photo_url' => $this->workerProfile->profile_photo_path ? 
                            \Storage::disk('public')->url($this->workerProfile->profile_photo_path) : null,
                        'cover_photo_path' => $this->workerProfile->cover_photo_path,
                        'created_at' => $this->workerProfile->created_at?->toISOString(),
                        'updated_at' => $this->workerProfile->updated_at?->toISOString(),
                    ];
                }
            ),
            
            // Status helpers
            'is_pending' => $this->isPending(),
            'is_under_review' => $this->isUnderReview(),
            'is_accepted' => $this->isAccepted(),
            'is_rejected' => $this->isRejected(),
            
            // Time information (simplified to avoid Carbon localization issues)
            'applied_ago' => $this->created_at ? $this->created_at->format('Y-m-d H:i:s') : null,
            'days_since_applied' => $this->created_at ? $this->created_at->diffInDays(now()) : null,
            'last_updated_ago' => $this->updated_at ? $this->updated_at->format('Y-m-d H:i:s') : null,
            
            // AI-powered match score (only for company admins viewing applications)
            // Returns saved score from database (calculated automatically when application is created)
            // Can be recalculated by adding ?recalculate_match_score=true
            'match_score' => $this->when(
                $this->canViewWorkerInfo($request),
                function () use ($request) {
                    // If match score exists in database, return it
                    if ($this->match_score) {
                        return $this->match_score;
                    }
                    
                    // If score doesn't exist and relationships are loaded, calculate it
                    if ($this->relationLoaded('job') && 
                        $this->job &&
                        $this->relationLoaded('workerProfile') && 
                        $this->workerProfile) {
                        try {
                            return $this->getOrCalculateMatchScore($request);
                        } catch (\Exception $e) {
                            \Log::error('Match score calculation failed in resource', [
                                'application_id' => $this->id,
                                'error' => $e->getMessage(),
                            ]);
                            return null;
                        }
                    }
                    
                    return null;
                }
            ),
        ];
    }

    /**
     * Get match score from database or calculate and save if not available
     */
    private function getOrCalculateMatchScore(Request $request): ?array
    {
        try {
            // Only calculate for company admins
            if (!$request->user() || !$request->user()->isCompanyRole()) {
                return null;
            }

            // Check if we should force recalculation
            $forceRecalculate = $request->get('recalculate_match_score') === 'true';

            // If score exists and is recent (less than 7 days), return it
            if (!$forceRecalculate && $this->match_score && $this->match_score_calculated_at) {
                $daysSinceCalculation = $this->match_score_calculated_at->diffInDays(now());
                
                if ($daysSinceCalculation < 7) {
                    \Log::info('Returning cached match score', [
                        'application_id' => $this->id,
                        'days_old' => $daysSinceCalculation,
                    ]);
                    return $this->match_score;
                }
            }

            // Calculate and save new score
            $jobMatchScoreService = app(\App\Application\Services\JobMatchScoreService::class);
            
            // Get the application model instance
            $application = $this->resource;
            
            return $jobMatchScoreService->calculateAndSaveMatchScore(
                $application,
                $forceRecalculate
            );
        } catch (\Exception $e) {
            \Log::error('Failed to get or calculate match score', [
                'application_id' => $this->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            // Return saved score if available, even if calculation failed
            return $this->match_score;
        }
    }

    /**
     * Check if the current user can view the cover letter.
     */
    private function canViewCoverLetter(Request $request): bool
    {
        if (!$request->user()) {
            return false;
        }

        // Admin can view all cover letters
        if ($request->user()->isAdmin()) {
            return true;
        }

        // Worker can view their own cover letter
        if ($request->user()->id === $this->worker_id) {
            return true;
        }

        // Company admin can view cover letters for their company's jobs
        if ($request->user()->isCompanyAdmin() && 
            $request->user()->company && 
            $this->relationLoaded('job')) {
            return $request->user()->company->id === $this->job->company_id;
        }

        return false;
    }

    /**
     * Check if the current user can view worker information.
     */
    private function canViewWorkerInfo(Request $request): bool
    {
        if (!$request->user()) {
            return false;
        }

        // Admin can view all worker info
        if ($request->user()->isAdmin()) {
            return true;
        }

        // Worker can view their own info
        if ($request->user()->id === $this->worker_id) {
            return true;
        }

        // Company admin can view worker info for applications to their jobs
        if ($request->user()->isCompanyAdmin() && 
            $request->user()->company && 
            $this->relationLoaded('job')) {
            \Log::info('ApplicationResource::canViewWorkerInfo - Company admin check', [
                'user_company_id' => $request->user()->company->id,
                'job_company_id' => $this->job->company_id,
                'can_view' => $request->user()->company->id === $this->job->company_id
            ]);
            return $request->user()->company->id === $this->job->company_id;
        }

        return false;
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
                'can_update_status' => $this->canUpdateStatus($request),
                'can_withdraw' => $this->canWithdraw($request),
                'next_possible_statuses' => $this->getNextPossibleStatuses($request),
            ],
        ];
    }

    /**
     * Check if the current user can update the application status.
     */
    private function canUpdateStatus(Request $request): bool
    {
        if (!$request->user()) {
            return false;
        }

        // Admin can update any status
        if ($request->user()->isAdmin()) {
            return true;
        }

        // Company admin can update status for their company's job applications
        if ($request->user()->isCompanyAdmin() && 
            $request->user()->company && 
            $this->relationLoaded('job')) {
            return $request->user()->company->id === $this->job->company_id;
        }

        return false;
    }

    /**
     * Check if the current user can withdraw the application.
     */
    private function canWithdraw(Request $request): bool
    {
        return $request->user() && 
               $request->user()->id === $this->worker_id && 
               ($this->isPending() || $this->isUnderReview());
    }

    /**
     * Get the next possible statuses for this application.
     */
    private function getNextPossibleStatuses(Request $request): array
    {
        if (!$this->canUpdateStatus($request)) {
            return [];
        }

        return match ($this->status) {
            'applied' => ['under_review', 'accepted', 'rejected'],
            'under_review' => ['accepted', 'rejected'],
            'accepted' => ['rejected'], // Can change mind
            'rejected' => ['under_review'], // Can reconsider
            default => []
        };
    }
}
