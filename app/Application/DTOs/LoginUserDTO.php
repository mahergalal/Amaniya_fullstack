<?php

namespace App\Application\DTOs;

/**
 * Login User Data Transfer Object
 * 
 * Encapsulates data required for user login.
 * Supports both email and phone number authentication.
 */
class LoginUserDTO
{
    public function __construct(
        public readonly string $identifier,
        public readonly string $password,
        public readonly bool $remember = false
    ) {}

    /**
     * Create DTO from array.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            identifier: $data['identifier'] ?? $data['email'] ?? '', // Support legacy 'email' field
            password: $data['password'],
            remember: $data['remember'] ?? false
        );
    }

    /**
     * Convert to array.
     */
    public function toArray(): array
    {
        return [
            'identifier' => $this->identifier,
            'password' => $this->password,
            'remember' => $this->remember,
        ];
    }
}
