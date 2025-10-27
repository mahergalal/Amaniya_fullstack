<?php

namespace App\Enums;

/**
 * User Status Enum
 * 
 * Defines the available user statuses in the Amaniya job platform system.
 * These statuses determine if a user account is active, inactive, or pending approval.
 * 
 * @OA\Schema(
 *     schema="UserStatus",
 *     type="string",
 *     enum={"active", "inactive", "pending"},
 *     description="Available user statuses in the system",
 *     example="active"
 * )
 */
enum UserStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case PENDING = 'pending';

    /**
     * Get all status values as an array.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get the display name for the status.
     */
    public function getDisplayName(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::INACTIVE => 'Inactive',
            self::PENDING => 'Pending',
        };
    }

    /**
     * Get the description for the status.
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::ACTIVE => 'User account is active and can access the system',
            self::INACTIVE => 'User account is inactive and cannot access the system',
            self::PENDING => 'User account is pending approval and has limited access',
        };
    }

    /**
     * Check if the status allows system access.
     */
    public function canAccessSystem(): bool
    {
        return $this === self::ACTIVE;
    }

    /**
     * Check if the status is pending approval.
     */
    public function isPending(): bool
    {
        return $this === self::PENDING;
    }

    /**
     * Check if the status is active.
     */
    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }

    /**
     * Check if the status is inactive.
     */
    public function isInactive(): bool
    {
        return $this === self::INACTIVE;
    }

    /**
     * Get enum values for validation rules.
     */
    public static function getValidationRule(): string
    {
        return 'in:' . implode(',', self::values());
    }

    /**
     * Get the default status for new users.
     */
    public static function getDefault(): self
    {
        return self::PENDING;
    }
}
