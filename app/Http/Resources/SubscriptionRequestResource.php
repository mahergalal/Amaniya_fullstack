<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionRequestResource extends JsonResource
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
            'subscription_plan_id' => $this->subscription_plan_id,
            'status' => $this->status,
            'rejection_reason' => $this->rejection_reason,
            'reviewed_by' => $this->reviewed_by,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
            
            'user' => $this->whenLoaded('user', function () {
                $user = $this->user;
                
                // Try to get workerProfile if it's loaded, otherwise null
                $workerProfile = null;
                if ($user->relationLoaded('workerProfile')) {
                    $workerProfile = $user->workerProfile;
                }
                
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone_number' => $workerProfile?->phone_number ?? null,
                    'nationality' => $workerProfile?->nationality ?? null,
                ];
            }),
            
            'subscription_plan' => $this->whenLoaded('subscriptionPlan', function () {
                return [
                    'id' => $this->subscriptionPlan->id,
                    'name' => $this->subscriptionPlan->name,
                    'slug' => $this->subscriptionPlan->slug,
                    'price' => $this->subscriptionPlan->price,
                    'formatted_price' => $this->subscriptionPlan->formatted_price ?? number_format($this->subscriptionPlan->price, 2),
                    'duration_months' => $this->subscriptionPlan->duration_months,
                ];
            }),
            
            'reviewer' => $this->whenLoaded('reviewer', function () {
                return [
                    'id' => $this->reviewer->id,
                    'name' => $this->reviewer->name,
                    'email' => $this->reviewer->email,
                ];
            }),
        ];
    }
}
