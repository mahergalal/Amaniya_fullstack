<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanySubscriptionResource extends JsonResource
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
            'company_subscription_plan_id' => $this->company_subscription_plan_id,
            'starts_at' => $this->starts_at,
            'expires_at' => $this->expires_at,
            'status' => $this->status,
            'amount_paid' => $this->amount_paid,
            'payment_method' => $this->payment_method,
            'transaction_id' => $this->transaction_id,
            'cancelled_at' => $this->cancelled_at,
            'cancellation_reason' => $this->cancellation_reason,
            'jobs_posted_count' => $this->jobs_posted_count,
            'profile_views_count' => $this->profile_views_count,
            'cv_downloads_count' => $this->cv_downloads_count,
            'downloaded_cv_ids' => $this->downloaded_cv_ids,
            'remaining_job_posts' => $this->remaining_job_posts ?? 0,
            'remaining_profile_views' => $this->remaining_profile_views ?? 0,
            'remaining_cv_downloads' => $this->remaining_cv_downloads ?? 0,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            
            // Relationships
            'company' => $this->whenLoaded('company', function () {
                return [
                    'id' => $this->company->id,
                    'name' => $this->company->name,
                    'industry' => $this->company->industry,
                ];
            }),
            'subscription_plan' => $this->when($this->relationLoaded('subscriptionPlan') && $this->subscriptionPlan !== null, function () {
                try {
                    $plan = $this->subscriptionPlan;
                    if (!$plan) {
                        return null;
                    }
                    
                    // Safely get formatted price
                    $formattedPrice = '$0.00/month';
                    if (isset($plan->price) && $plan->price !== null) {
                        try {
                            $formattedPrice = '$' . number_format((float)$plan->price, 2) . '/month';
                        } catch (\Exception $e) {
                            \Log::warning('Error formatting price', ['price' => $plan->price, 'error' => $e->getMessage()]);
                        }
                    }
                    
                    return [
                        'id' => $plan->id ?? null,
                        'name' => $plan->name ?? '',
                        'slug' => $plan->slug ?? '',
                        'price' => $plan->price ?? 0,
                        'formatted_price' => $formattedPrice,
                        'job_posts_limit' => $plan->job_posts_limit ?? 0,
                        'profile_views_limit' => $plan->profile_views_limit ?? 0,
                        'cv_downloads_limit' => $plan->cv_downloads_limit ?? 0,
                        'features' => $plan->features ?? [],
                        'profile_viewing_type' => $plan->profile_viewing_type ?? 'applied_only',
                    ];
                } catch (\Exception $e) {
                    \Log::error('Error transforming subscription plan in resource', [
                        'subscription_id' => $this->id,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                    return null;
                }
            }),
        ];
    }
}
