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
        ];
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
