<?php

namespace App\Application\DTOs;

/**
 * Update Application Status Data Transfer Object
 * 
 * Encapsulates data required for updating application status.
 */
class UpdateApplicationStatusDTO
{
    public function __construct(
        public readonly string $status,
        public readonly ?string $notes = null
    ) {}

    /**
     * Create DTO from array.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            status: $data['status'],
            notes: $data['notes'] ?? null
        );
    }

    /**
     * Convert to array.
     */
    public function toArray(): array
    {
        return array_filter([
            'status' => $this->status,
            'notes' => $this->notes,
        ], fn($value) => $value !== null);
    }
}
