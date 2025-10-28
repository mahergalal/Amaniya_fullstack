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
            'remaining_job_posts' => $this->remaining_job_posts,
            'remaining_profile_views' => $this->remaining_profile_views,
            'remaining_cv_downloads' => $this->remaining_cv_downloads,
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
            'subscription_plan' => $this->whenLoaded('subscriptionPlan', function () {
                return [
                    'id' => $this->subscriptionPlan->id,
                    'name' => $this->subscriptionPlan->name,
                    'slug' => $this->subscriptionPlan->slug,
                    'price' => $this->subscriptionPlan->price,
                    'formatted_price' => $this->subscriptionPlan->formatted_price,
                    'job_posts_limit' => $this->subscriptionPlan->job_posts_limit,
                    'profile_views_limit' => $this->subscriptionPlan->profile_views_limit,
                    'cv_downloads_limit' => $this->subscriptionPlan->cv_downloads_limit,
                    'features' => $this->subscriptionPlan->features,
                ];
            }),
        ];
    }
}
