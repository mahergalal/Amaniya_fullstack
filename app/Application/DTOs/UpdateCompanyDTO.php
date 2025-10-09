<?php

namespace App\Application\DTOs;

/**
 * Update Company Data Transfer Object
 * 
 * Encapsulates data required for updating a company profile.
 */
class UpdateCompanyDTO
{
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $industry = null,
        public readonly ?string $size = null,
        public readonly ?string $location = null,
        public readonly ?string $description = null,
        public readonly ?string $logoPath = null
    ) {}

    /**
     * Create DTO from array.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'] ?? null,
            industry: $data['industry'] ?? null,
            size: $data['size'] ?? null,
            location: $data['location'] ?? null,
            description: $data['description'] ?? null,
            logoPath: $data['logo_path'] ?? null
        );
    }

    /**
     * Convert to array (excluding null values).
     */
    public function toArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'industry' => $this->industry,
            'size' => $this->size,
            'location' => $this->location,
            'description' => $this->description,
            'logo_path' => $this->logoPath,
        ], fn($value) => $value !== null);
    }
}
