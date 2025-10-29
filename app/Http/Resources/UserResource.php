<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @OA\Schema(
 *     schema="User",
 *     type="object",
 *     title="User",
 *     description="User model with comprehensive personal information",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="John Doe"),
 *     @OA\Property(property="email", type="string", format="email", example="john@example.com"),
 *     @OA\Property(property="role", type="string", enum={"worker", "company_admin", "hr_company", "super_admin"}, example="worker"),
 *     @OA\Property(property="status", type="string", enum={"active", "inactive", "pending"}, example="active"),
 *     @OA\Property(property="first_name", type="string", example="John"),
 *     @OA\Property(property="last_name", type="string", example="Doe"),
 *     @OA\Property(property="birth_date", type="string", format="date", example="1990-05-15"),
 *     @OA\Property(property="country_of_residence", type="string", example="United States"),
 *     @OA\Property(property="gender", type="string", enum={"male", "female"}, example="male"),
 *     @OA\Property(property="phone_number", type="string", example="1234567890"),
 *     @OA\Property(property="phone_country_code", type="string", example="+1"),
 *     @OA\Property(property="formatted_phone", type="string", example="+1 1234567890"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2024-01-01T12:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2024-01-01T12:00:00Z")
 * )
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Ensure we always return a valid role
        $role = $this->getRoleNames()->first() ?: $this->role;
        
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $role,
            'status' => $this->status?->value ?? 'pending',
            
            // Company information (for company admins)
            'company_id' => $this->company_id,
            'company' => $this->whenLoaded('company', function () {
                return [
                    'id' => $this->company->id,
                    'name' => $this->company->name,
                ];
            }),
            
            // Personal Information (now from worker profile)
            'first_name' => $this->workerProfile?->first_name,
            'last_name' => $this->workerProfile?->last_name,
            'birth_date' => $this->workerProfile?->birth_date?->format('Y-m-d'),
            'gender' => $this->workerProfile?->gender,
            'phone_number' => $this->workerProfile?->phone_number,
            'phone_country_code' => $this->workerProfile?->phone_country_code,
            'formatted_phone' => $this->getFormattedPhoneAttribute(),
            
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /**
     * Get the formatted phone number.
     */
    private function getFormattedPhoneAttribute(): ?string
    {
        $phoneNumber = $this->workerProfile?->phone_number;
        $phoneCountryCode = $this->workerProfile?->phone_country_code;
        
        if (!$phoneNumber || !$phoneCountryCode) {
            return null;
        }
        
        return $phoneCountryCode . ' ' . $phoneNumber;
    }
}