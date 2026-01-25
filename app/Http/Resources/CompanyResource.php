<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Company Resource
 * 
 * Transforms Company model into a structured JSON response.
 * Includes business metrics and job statistics.
 *
 * @OA\Schema(
 *     schema="Company",
 *     title="Company",
 *     description="Company model",
 *     @OA\Property(property="id", type="integer", format="int64", description="Company ID", example=1),
 *     @OA\Property(property="user_id", type="integer", description="User ID of company admin", example=1),
 *     @OA\Property(property="name", type="string", description="Company name", example="Tech Corp Inc"),
 *     @OA\Property(property="industry", type="string", description="Industry type", example="Technology"),
 *     @OA\Property(property="size", type="string", enum={"startup", "small", "medium", "large", "enterprise"}, description="Company size", example="medium"),
 *     @OA\Property(property="formatted_size", type="string", description="Human readable company size", example="Medium (50-200 employees)"),
 *     @OA\Property(property="location", type="string", description="Company location", example="New York, NY"),
 *     @OA\Property(property="description", type="string", description="Company description", example="Leading technology company..."),
 *     @OA\Property(property="logo_url", type="string", format="url", description="Company logo URL", example="https://example.com/logo.png"),
 *     @OA\Property(property="cover_photo_url", type="string", format="url", description="Company cover photo URL", example="https://example.com/storage/cover-photos/company-cover.jpg"),
 *     @OA\Property(property="city", type="string", description="Company city", example="Dubai"),
 *     @OA\Property(property="country", type="string", description="Company country code", example="uae"),
 *     @OA\Property(property="country_label", type="string", description="Company country name", example="United Arab Emirates"),
 *     @OA\Property(property="address", type="string", description="Company address", example="Sheikh Zayed Road, Business Bay"),
 *     @OA\Property(property="postal_code", type="string", description="Postal/ZIP code", example="12345"),
 *     @OA\Property(property="contact_person_name", type="string", description="Contact person name", example="Ahmed Al-Rashid"),
 *     @OA\Property(property="contact_person_designation", type="string", description="Contact person designation", example="HR Manager"),
 *     @OA\Property(property="contact_phone", type="string", description="Contact phone number", example="+971501234567"),
 *     @OA\Property(property="contact_email", type="string", format="email", description="Contact email", example="hr@company.ae"),
 *     @OA\Property(property="website_url", type="string", format="url", description="Company website", example="https://www.company.ae"),
 *     @OA\Property(property="company_type", type="string", enum={"corporate", "startup", "sme", "enterprise", "non_profit", "government", "educational"}, description="Company type", example="corporate"),
 *     @OA\Property(property="company_type_label", type="string", description="Company type label", example="Corporate"),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Creation timestamp"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Last update timestamp"),
 *     @OA\Property(property="jobs_count", type="integer", description="Total number of jobs", example=25),
 *     @OA\Property(property="active_jobs_count", type="integer", description="Number of active jobs", example=15)
 * )
 */
class CompanyResource extends JsonResource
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
            'name' => $this->name,
            'industry' => $this->industry,
            'size' => $this->size,
            'formatted_size' => $this->formatted_size,
            'location' => $this->location,
            'description' => $this->description,
            'logo_url' => $this->logo_url,
            'logo_path' => $this->logo_path,
            'cover_photo_url' => $this->when(
                $this->cover_photo_path,
                asset('storage/' . $this->cover_photo_path)
            ),
            
            // New contact and location fields
            'city' => $this->city,
            'country' => $this->country?->value, // Enum value for frontend
            'country_label' => $this->country?->getLabel(), // Human-readable label
            'address' => $this->address,
            'postal_code' => $this->postal_code,
            'contact_person_name' => $this->contact_person_name,
            'contact_person_designation' => $this->contact_person_designation,
            'contact_phone' => $this->contact_phone,
            'contact_email' => $this->contact_email,
            'website_url' => $this->website_url,
            'company_type' => $this->company_type?->value, // Enum value for frontend
            'company_type_label' => $this->company_type?->getLabel(), // Human-readable label
            
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
            
            // User relationship
            'user' => $this->when(
                $this->relationLoaded('user'),
                new UserResource($this->user)
            ),
            
            // Job statistics
            'jobs_count' => $this->when(
                $this->relationLoaded('jobs') || isset($this->jobs_count),
                $this->jobs_count ?? $this->jobs()->count()
            ),
            
            'active_jobs_count' => $this->when(
                $this->relationLoaded('jobs') || isset($this->active_jobs_count),
                $this->active_jobs_count ?? $this->jobs()->where('status', 'active')->count()
            ),
            
            // Recent jobs (public)
            'recent_jobs' => $this->when(
                $this->relationLoaded('jobs'),
                JobResource::collection(
                    $this->jobs()->where('status', 'active')->latest()->take(3)->get()
                )
            ),
            
            // Detailed statistics (only for company owner or admin)
            'detailed_statistics' => $this->when(
                $this->canViewDetailedStats($request),
                function () {
                    return [
                        'total_applications' => $this->total_applications,
                        'pending_applications' => $this->jobs()->withCount([
                            'applications as pending_count' => function ($query) {
                                $query->where('status', 'applied');
                            }
                        ])->get()->sum('pending_count'),
                        'jobs_by_status' => [
                            'active' => $this->jobs()->where('status', 'active')->count(),
                            'inactive' => $this->jobs()->where('status', 'inactive')->count(),
                            'closed' => $this->jobs()->where('status', 'closed')->count(),
                        ],
                    ];
                }
            ),
        ];
    }

    /**
     * Check if the current user can view detailed statistics.
     */
    private function canViewDetailedStats(Request $request): bool
    {
        if (!$request->user()) {
            return false;
        }

        // Admin can view all company stats
        if ($request->user()->isAdmin()) {
            return true;
        }

        // Company admin can view their own company stats
        if ($request->user()->isCompanyAdmin() && $request->user()->company) {
            return $request->user()->company->id === $this->id;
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
                'is_hiring' => $this->jobs()->where('status', 'active')->exists(),
                'founded' => $this->created_at->format('Y'),
                'can_edit' => $this->canViewDetailedStats($request),
            ],
        ];
    }
}
