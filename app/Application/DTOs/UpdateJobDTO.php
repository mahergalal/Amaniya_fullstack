<?php

namespace App\Application\DTOs;

/**
 * Update Job Data Transfer Object
 * 
 * Encapsulates data required for updating a job posting.
 */
class UpdateJobDTO
{
    public function __construct(
        public readonly ?string $title = null,
        public readonly ?string $description = null,
        public readonly ?string $requirements = null,
        public readonly ?float $salaryMin = null,
        public readonly ?float $salaryMax = null,
        public readonly ?string $location = null,
        public readonly ?string $country = null,
        public readonly ?string $city = null,
        public readonly ?string $type = null,
        public readonly ?string $category = null,
        public readonly ?string $status = null
    ) {}

    /**
     * Create DTO from array.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            title: $data['title'] ?? null,
            description: $data['description'] ?? null,
            requirements: $data['requirements'] ?? null,
            salaryMin: $data['salary_min'] ?? null,
            salaryMax: $data['salary_max'] ?? null,
            location: $data['location'] ?? null,
            country: $data['country'] ?? null,
            city: $data['city'] ?? null,
            type: $data['type'] ?? null,
            category: $data['category'] ?? null,
            status: $data['status'] ?? null
        );
    }

    /**
     * Convert to array (excluding null values).
     */
    public function toArray(): array
    {
        return array_filter([
            'title' => $this->title,
            'description' => $this->description,
            'requirements' => $this->requirements,
            'salary_min' => $this->salaryMin,
            'salary_max' => $this->salaryMax,
            'location' => $this->location,
            'country' => $this->country,
            'city' => $this->city,
            'type' => $this->type,
            'category' => $this->category,
            'status' => $this->status,
        ], fn($value) => $value !== null);
    }
}
