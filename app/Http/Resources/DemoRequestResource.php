<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * DemoRequest Resource
 * 
 * Transforms DemoRequest model into a structured JSON response.
 * Includes formatted fields and status information.
 */
class DemoRequestResource extends JsonResource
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
            'full_name' => $this->full_name,
            'contact_number' => $this->contact_number,
            'email' => $this->email,
            'city' => $this->city,
            'country' => $this->country?->value,
            'country_label' => $this->country_label,
            'organization_name' => $this->organization_name,
            'industry' => $this->industry,
            'industry_label' => $this->industry_label,
            'status' => $this->status,
            'status_label' => ucfirst($this->status),
            'notes' => $this->notes,
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
            'created_ago' => $this->created_at->diffForHumans(),
        ];
    }
}

