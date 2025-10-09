<?php

namespace App\Application\DTOs;

use App\Enums\UserRole;

/**
 * Data Transfer Object for creating HR users
 */
class CreateHRUserDTO
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $password,
        public readonly int $companyId,
        public readonly UserRole $role = UserRole::HR_COMPANY
    ) {}

    /**
     * Create DTO from array data
     */
    public static function fromArray(array $data, int $companyId): self
    {
        return new self(
            name: $data['name'],
            email: $data['email'],
            password: $data['password'],
            companyId: $companyId
        );
    }

    /**
     * Convert DTO to array
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
            'role' => $this->role->value,
            'company_id' => $this->companyId,
        ];
    }
}
