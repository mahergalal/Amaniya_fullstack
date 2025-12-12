<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanySubscriptionRequestResource extends JsonResource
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
            'company' => $this->whenLoaded('company', function () {
                return [
                    'id' => $this->company->id ?? null,
                    'name' => $this->company->name ?? null,
                    'email' => $this->company->email ?? null,
                ];
            }),
            'company_subscription_plan_id' => $this->company_subscription_plan_id,
            'subscription_plan' => $this->whenLoaded('subscriptionPlan', function () {
                return [
                    'id' => $this->subscriptionPlan->id ?? null,
                    'name' => $this->subscriptionPlan->name ?? null,
                    'slug' => $this->subscriptionPlan->slug ?? null,
                    'price' => $this->subscriptionPlan->price ?? 0,
                    'formatted_price' => $this->subscriptionPlan->formatted_price ?? '0.00',
                    'description' => $this->subscriptionPlan->description ?? null,
                    'job_posts_limit' => $this->subscriptionPlan->job_posts_limit ?? 0,
                    'profile_views_limit' => $this->subscriptionPlan->profile_views_limit ?? 0,
                    'cv_downloads_limit' => $this->subscriptionPlan->cv_downloads_limit ?? 0,
                    'profile_viewing_type' => $this->subscriptionPlan->profile_viewing_type ?? 'applied_only',
                ];
            }),
            'contact_name' => $this->contact_name,
            'contact_email' => $this->contact_email,
            'contact_phone' => $this->contact_phone,
            'country' => $this->country,
            'city' => $this->city,
            'status' => $this->status,
            'admin_notes' => $this->admin_notes,
            'reviewed_by' => $this->reviewed_by,
            'reviewer' => $this->whenLoaded('reviewer', function () {
                return [
                    'id' => $this->reviewer->id ?? null,
                    'name' => $this->reviewer->name ?? null,
                    'email' => $this->reviewer->email ?? null,
                ];
            }),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
