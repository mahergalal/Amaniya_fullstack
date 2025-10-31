<?php

namespace App\Application\DTOs;

/**
 * Create Job Data Transfer Object
 * 
 * Encapsulates data required for creating a job posting.
 */
class CreateJobDTO
{
    public function __construct(
        public readonly int $companyId,
        public readonly int $userId,
        public readonly string $title,
        public readonly ?string $description = null,
        public readonly ?string $requirements = null,
        public readonly ?float $salaryMin = null,
        public readonly ?float $salaryMax = null,
        public readonly ?string $location = null,
        public readonly ?string $country = null,
        public readonly ?string $city = null,
        public readonly string $type = 'full_time',
        public readonly string $status = 'active',
        public readonly ?string $category = null
    ) {}

    /**
     * Create DTO from array.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            companyId: $data['company_id'],
            userId: $data['user_id'],
            title: $data['title'],
            description: $data['description'] ?? null,
            requirements: $data['requirements'] ?? null,
            salaryMin: $data['salary_min'] ?? null,
            salaryMax: $data['salary_max'] ?? null,
            location: $data['location'] ?? null,
            country: $data['country'] ?? null,
            city: $data['city'] ?? null,
            type: $data['type'] ?? 'full_time',
            status: $data['status'] ?? 'active',
            category: $data['category'] ?? null
        );
    }

    /**
     * Convert to array.
     */
    public function toArray(): array
    {
        return [
            'company_id' => $this->companyId,
            'user_id' => $this->userId,
            'title' => $this->title,
            'description' => $this->description,
            'requirements' => $this->requirements,
            'salary_min' => $this->salaryMin,
            'salary_max' => $this->salaryMax,
            'location' => $this->location,
            'country' => $this->country,
            'city' => $this->city,
            'type' => $this->type,
            'status' => $this->status,
            'category' => $this->category,
        ];
    }
}
