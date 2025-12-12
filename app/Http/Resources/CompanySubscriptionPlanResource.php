<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanySubscriptionPlanResource extends JsonResource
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
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'price' => $this->price,
            'formatted_price' => $this->formatted_price,
            'job_posts_limit' => $this->job_posts_limit,
            'profile_views_limit' => $this->profile_views_limit,
            'cv_downloads_limit' => $this->cv_downloads_limit,
            'priority_order' => $this->priority_order,
            'is_active' => $this->is_active,
            'plan_type' => $this->plan_type,
            'plan_color' => $this->plan_color,
            'features' => $this->features,
            'profile_viewing_type' => $this->profile_viewing_type ?? 'applied_only',
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
