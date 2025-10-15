<?php

namespace App\Enums;

/**
 * Company Size Enum
 * 
 * Defines the different company size categories.
 * These categories help job seekers understand the company scale and work environment.
 * 
 * @OA\Schema(
 *     schema="CompanySize",
 *     type="string",
 *     enum={"startup", "small", "medium", "large", "enterprise"},
 *     description="Company size categories",
 *     example="medium"
 * )
 */
enum CompanySize: string
{
    case STARTUP = 'startup';
    case SMALL = 'small';
    case MEDIUM = 'medium';
    case LARGE = 'large';
    case ENTERPRISE = 'enterprise';

    /**
     * Get all company size values as an array.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get all company size values as an array (alias for values).
     */
    public static function getAllValues(): array
    {
        return self::values();
    }

    /**
     * Get the display name for the company size.
     */
    public function getDisplayName(): string
    {
        return match ($this) {
            self::STARTUP => 'Startup',
            self::SMALL => 'Small',
            self::MEDIUM => 'Medium',
            self::LARGE => 'Large',
            self::ENTERPRISE => 'Enterprise',
        };
    }

    /**
     * Get the employee count range for the company size.
     */
    public function getEmployeeRange(): string
    {
        return match ($this) {
            self::STARTUP => '1-10 employees',
            self::SMALL => '11-50 employees',
            self::MEDIUM => '51-200 employees',
            self::LARGE => '201-1000 employees',
            self::ENTERPRISE => '1000+ employees',
        };
    }

    /**
     * Get the description for the company size.
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::STARTUP => 'Early-stage startup with small team and high growth potential',
            self::SMALL => 'Small company with focused team and agile operations',
            self::MEDIUM => 'Medium-sized company with established processes and growing team',
            self::LARGE => 'Large company with structured departments and established culture',
            self::ENTERPRISE => 'Large enterprise with global presence and complex organizational structure',
        };
    }

    /**
     * Check if the company size is startup or small.
     */
    public function isSmallCompany(): bool
    {
        return in_array($this, [self::STARTUP, self::SMALL]);
    }

    /**
     * Check if the company size is large or enterprise.
     */
    public function isLargeCompany(): bool
    {
        return in_array($this, [self::LARGE, self::ENTERPRISE]);
    }

    /**
     * Get company sizes suitable for entry-level positions.
     */
    public static function getEntryLevelFriendlySizes(): array
    {
        return [self::STARTUP, self::SMALL, self::MEDIUM];
    }

    /**
     * Get company sizes suitable for senior positions.
     */
    public static function getSeniorLevelFriendlySizes(): array
    {
        return [self::MEDIUM, self::LARGE, self::ENTERPRISE];
    }

    /**
     * Get enum values for validation rules.
     */
    public static function getValidationRule(): string
    {
        return 'in:' . implode(',', self::values());
    }
}
