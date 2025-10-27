<?php

namespace App\Application\DTOs;

/**
 * Job Search Data Transfer Object
 * 
 * Encapsulates search criteria for job filtering.
 */
class JobSearchDTO
{
    public function __construct(
        public readonly ?string $title = null,
        public readonly ?string $location = null,
        public readonly ?string $type = null,
        public readonly ?string $category = null,
        public readonly ?float $minSalary = null,
        public readonly ?float $maxSalary = null,
        public readonly ?int $companyId = null,
        public readonly ?string $description = null,
        public readonly bool $includeInactive = false,
        public readonly int $perPage = 15,
        public readonly int $page = 1,
        public readonly ?int $cursor = null,
        public readonly ?string $status = null
    ) {}

    /**
     * Create DTO from array.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            title: $data['search'] ?? $data['title'] ?? null,
            location: $data['location'] ?? null,
            type: $data['type'] ?? null,
            category: $data['category'] ?? null,
            minSalary: $data['min_salary'] ?? null,
            maxSalary: $data['max_salary'] ?? null,
            companyId: $data['company_id'] ?? null,
            description: $data['description'] ?? null,
            includeInactive: $data['include_inactive'] ?? false,
            perPage: $data['per_page'] ?? 15,
            page: $data['page'] ?? 1,
            cursor: $data['cursor'] ?? null,
            status: $data['status'] ?? null
        );
    }

    /**
     * Convert to array for repository search.
     */
    public function toArray(): array
    {
        return array_filter([
            'title' => $this->title,
            'location' => $this->location,
            'type' => $this->type,
            'category' => $this->category,
            'min_salary' => $this->minSalary,
            'max_salary' => $this->maxSalary,
            'company_id' => $this->companyId,
            'description' => $this->description,
            'include_inactive' => $this->includeInactive,
            'status' => $this->status,
        ], fn($value) => $value !== null && $value !== false);
    }
}
