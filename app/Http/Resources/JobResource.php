<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Job Resource
 * 
 * Transforms Job model into a structured JSON response.
 * Includes computed fields, application status, and company information.
 *
 * @OA\Schema(
 *     schema="Job",
 *     title="Job",
 *     description="Job model",
 *     @OA\Property(property="id", type="integer", format="int64", description="Job ID", example=1),
 *     @OA\Property(property="company_id", type="integer", description="Company ID", example=1),
 *     @OA\Property(property="title", type="string", description="Job title", example="Senior PHP Developer"),
 *     @OA\Property(property="description", type="string", description="Job description", example="We are looking for an experienced PHP developer..."),
 *     @OA\Property(property="requirements", type="string", description="Job requirements", example="5+ years of PHP experience, Laravel expertise"),
 *     @OA\Property(property="salary_min", type="integer", description="Minimum salary", example=50000),
 *     @OA\Property(property="salary_max", type="integer", description="Maximum salary", example=80000),
 *     @OA\Property(property="salary_range", type="string", description="Formatted salary range", example="$50,000 - $80,000"),
     *     @OA\Property(property="location", type="string", description="Job location", example="New York, NY"),
     *     @OA\Property(property="country", type="string", description="Job country", example="united_states"),
     *     @OA\Property(property="city", type="string", description="Job city", example="New York"),
     *     @OA\Property(property="formatted_country", type="string", description="Formatted country name", example="United States"),
     *     @OA\Property(property="type", type="string", description="Job type", example="full_time"),
 *     @OA\Property(property="formatted_type", type="string", description="Formatted job type", example="Full Time"),
 *     @OA\Property(property="category", type="string", description="Job category", example="it_software"),
 *     @OA\Property(property="formatted_category", type="string", description="Formatted job category", example="IT / Software"),
 *     @OA\Property(property="status", type="string", description="Job status", example="active"),
 *     @OA\Property(property="is_accepting_applications", type="boolean", description="Whether job is accepting applications", example=true),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Creation timestamp", example="2023-10-27T10:00:00.000000Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Last update timestamp", example="2023-10-27T10:00:00.000000Z"),
 *     @OA\Property(property="applications_count", type="integer", description="Number of applications", example=15),
 *     @OA\Property(property="posted_ago", type="string", description="Human readable time since posted", example="2 days ago"),
 *     @OA\Property(property="is_recent", type="boolean", description="Whether job was posted within 7 days", example=true)
 * )
 */
class JobResource extends JsonResource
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
            'company_id' => $this->company_id,
            'title' => $this->title,
            'description' => $this->description,
            'requirements' => $this->requirements,
            'salary_min' => $this->salary_min,
            'salary_max' => $this->salary_max,
            'salary_range' => $this->salary_range,
            'location' => $this->location,
            'country' => $this->country,
            'city' => $this->city,
            'formatted_country' => $this->formatted_country,
            'type' => $this->type,
            'formatted_type' => $this->formatted_type,
            'category' => $this->category,
            'formatted_category' => $this->formatted_category,
            'status' => $this->status,
            'is_accepting_applications' => $this->isAcceptingApplications(),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
            
            // Company information
            'company' => $this->when(
                $this->relationLoaded('company'),
                new CompanyResource($this->company)
            ),
            
            // Application statistics
            'applications_count' => $this->when(
                $this->relationLoaded('applications') || isset($this->applications_count),
                $this->applications_count ?? $this->applications()->count()
            ),
            
            // View statistics
            'views_count' => $this->views_count ?? 0,
            
            // User-specific information
            'user_has_applied' => $this->when(
                $request->user() && $request->user()->isWorker(),
                function () use ($request) {
                    return $this->hasUserApplied($request->user()->id);
                }
            ),
            
            'user_application' => $this->when(
                $request->user() && $request->user()->isWorker() && $this->relationLoaded('applications'),
                function () use ($request) {
                    $application = $this->applications()->where('worker_id', $request->user()->id)->first();
                    return $application ? new ApplicationResource($application) : null;
                }
            ),
            
            // Detailed applications (only for company owner or admin)
            'applications' => $this->when(
                $this->canViewApplications($request) && $this->relationLoaded('applications'),
                ApplicationResource::collection($this->applications)
            ),
            
            // Job matching score for workers
            'match_score' => $this->when(
                $request->user() && $request->user()->isWorker() && $request->user()->workerProfile,
                function () use ($request) {
                    return $this->calculateMatchScore($request->user()->workerProfile);
                }
            ),
            
            // Time-based information
            'posted_ago' => $this->created_at->diffForHumans(),
            'is_recent' => $this->created_at->isAfter(now()->subDays(7)),
            'days_since_posted' => $this->created_at->diffInDays(now()),
            
            // SEO and metadata
            'slug' => $this->generateSlug(),
            'share_url' => $this->generateShareUrl(),
        ];
    }

    /**
     * Check if the current user can view applications for this job.
     */
    private function canViewApplications(Request $request): bool
    {
        if (!$request->user()) {
            return false;
        }

        // Admin can view all applications
        if ($request->user()->isAdmin()) {
            return true;
        }

        // Company admin can view applications for their company's jobs
        if ($request->user()->isCompanyAdmin() && $request->user()->company) {
            return $request->user()->company->id === $this->company_id;
        }

        return false;
    }

    /**
     * Calculate job match score for a worker profile.
     */
    private function calculateMatchScore($workerProfile): int
    {
        if (!$workerProfile || empty($workerProfile->skills)) {
            return 0;
        }

        $jobText = strtolower($this->title . ' ' . $this->description . ' ' . $this->requirements);
        $workerSkills = array_map('strtolower', $workerProfile->skills);
        
        $matchingSkills = 0;
        foreach ($workerSkills as $skill) {
            if (str_contains($jobText, $skill)) {
                $matchingSkills++;
            }
        }

        // Calculate percentage match
        $matchPercentage = (count($workerSkills) > 0) 
            ? ($matchingSkills / count($workerSkills)) * 100 
            : 0;

        // Bonus points for location match
        if ($this->location && $workerProfile->user && 
            str_contains(strtolower($this->location), 'remote')) {
            $matchPercentage += 10;
        }

        // Bonus points for experience level match
        if ($workerProfile->experience !== null) {
            $requiredExperience = $this->extractRequiredExperience();
            if ($requiredExperience && $workerProfile->experience >= $requiredExperience) {
                $matchPercentage += 15;
            }
        }

        return min(100, round($matchPercentage));
    }

    /**
     * Extract required experience from job description.
     */
    private function extractRequiredExperience(): ?int
    {
        $text = strtolower($this->description . ' ' . $this->requirements);
        
        // Look for patterns like "2+ years", "3-5 years", "minimum 4 years"
        if (preg_match('/(\d+)[\+\-\s]*years?/', $text, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    /**
     * Generate a SEO-friendly slug for the job.
     */
    private function generateSlug(): string
    {
        $slug = strtolower($this->title);
        $slug = preg_replace('/[^a-z0-9\s\-]/', '', $slug);
        $slug = preg_replace('/[\s\-]+/', '-', $slug);
        return trim($slug, '-') . '-' . $this->id;
    }

    /**
     * Generate a shareable URL for the job.
     */
    private function generateShareUrl(): string
    {
        return url('/jobs/' . $this->generateSlug());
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
                'can_apply' => $request->user() && 
                             $request->user()->isWorker() && 
                             $this->isAcceptingApplications() && 
                             !$this->hasUserApplied($request->user()->id),
                'can_edit' => $this->canViewApplications($request),
                'view_count' => $this->getViewCount(), // You might want to implement view tracking
            ],
        ];
    }

    /**
     * Get view count for the job.
     */
    private function getViewCount(): int
    {
        return $this->views_count ?? 0;
    }
}
