<?php

namespace App\Application\DTOs;

/**
 * Data Transfer Object for updating HR users
 */
class UpdateHRUserDTO
{
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $email = null,
        public readonly ?string $password = null
    ) {}

    /**
     * Create DTO from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'] ?? null,
            email: $data['email'] ?? null,
            password: $data['password'] ?? null
        );
    }

    /**
     * Convert DTO to array
     */
    public function toArray(): array
    {
        $data = [];
        
        if ($this->name !== null) {
            $data['name'] = $this->name;
        }
        
        if ($this->email !== null) {
            $data['email'] = $this->email;
        }
        
        if ($this->password !== null) {
            $data['password'] = $this->password;
        }
        
        return $data;
    }
}
