<?php

namespace App\Application\DTOs;

/**
 * Create Company Data Transfer Object
 * 
 * Encapsulates data required for creating a company profile.
 */
class CreateCompanyDTO
{
    public function __construct(
        public readonly int $userId,
        public readonly string $name,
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
            userId: $data['user_id'],
            name: $data['name'],
            industry: $data['industry'] ?? null,
            size: $data['size'] ?? null,
            location: $data['location'] ?? null,
            description: $data['description'] ?? null,
            logoPath: $data['logo_path'] ?? null
        );
    }

    /**
     * Convert to array.
     */
    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'name' => $this->name,
            'industry' => $this->industry,
            'size' => $this->size,
            'location' => $this->location,
            'description' => $this->description,
            'logo_path' => $this->logoPath,
        ];
    }
}
