<?php

namespace App\Enums;

/**
 * User Role Enum
 * 
 * Defines the available user roles in the Amaniya job platform system.
 * These roles determine user permissions and access levels.
 * 
 * @OA\Schema(
 *     schema="UserRole",
 *     type="string",
 *     enum={"worker", "company_admin", "hr_company", "super_admin"},
 *     description="Available user roles in the system",
 *     example="worker"
 * )
 */
enum UserRole: string
{
    case WORKER = 'worker';
    case COMPANY_ADMIN = 'company_admin';
    case HR_COMPANY = 'hr_company';
    case SUPER_ADMIN = 'super_admin';

    /**
     * Get all role values as an array.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get the display name for the role.
     */
    public function getDisplayName(): string
    {
        return match ($this) {
            self::WORKER => 'Worker',
            self::COMPANY_ADMIN => 'Company Admin',
            self::HR_COMPANY => 'HR Company',
            self::SUPER_ADMIN => 'Super Admin',
        };
    }

    /**
     * Get the description for the role.
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::WORKER => 'Job seeker who can apply for positions and manage their profile',
            self::COMPANY_ADMIN => 'Company administrator with full company management capabilities',
            self::HR_COMPANY => 'HR representative who can manage jobs, applications, and view worker profiles',
            self::SUPER_ADMIN => 'Super administrator with full system access including system management',
        };
    }

    /**
     * Check if the role is an admin role.
     */
    public function isAdmin(): bool
    {
        return in_array($this, [self::COMPANY_ADMIN, self::SUPER_ADMIN]);
    }

    /**
     * Check if the role is a company role.
     */
    public function isCompanyRole(): bool
    {
        return in_array($this, [self::COMPANY_ADMIN, self::HR_COMPANY, self::SUPER_ADMIN]);
    }

    /**
     * Check if the role is an HR role.
     */
    public function isHRRole(): bool
    {
        return $this === self::HR_COMPANY;
    }

    /**
     * Get roles that can manage other users.
     */
    public static function getManagementRoles(): array
    {
        return [self::COMPANY_ADMIN, self::SUPER_ADMIN];
    }

    /**
     * Get roles that can post jobs.
     */
    public static function getJobPostingRoles(): array
    {
        return [self::COMPANY_ADMIN, self::HR_COMPANY, self::SUPER_ADMIN];
    }

    /**
     * Get roles that can manage applications.
     */
    public static function getApplicationManagementRoles(): array
    {
        return [self::COMPANY_ADMIN, self::HR_COMPANY, self::SUPER_ADMIN];
    }

    /**
     * Get enum values for validation rules.
     */
    public static function getValidationRule(): string
    {
        return 'in:' . implode(',', self::values());
    }
}
