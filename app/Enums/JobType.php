<?php

namespace App\Enums;

/**
 * Job Type Enum
 * 
 * Defines the different types of employment available in job postings.
 * These types affect job search filters and candidate expectations.
 * 
 * @OA\Schema(
 *     schema="JobType",
 *     type="string",
 *     enum={"full_time", "part_time", "contract", "freelance", "internship", "remote"},
 *     description="Types of employment available in job postings",
 *     example="full_time"
 * )
 */
enum JobType: string
{
    case FULL_TIME = 'full_time';
    case PART_TIME = 'part_time';
    case CONTRACT = 'contract';
    case FREELANCE = 'freelance';
    case INTERNSHIP = 'internship';
    case REMOTE = 'remote';

    /**
     * Get all job type values as an array.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get the display name for the job type.
     */
    public function getDisplayName(): string
    {
        return match ($this) {
            self::FULL_TIME => 'Full Time',
            self::PART_TIME => 'Part Time',
            self::CONTRACT => 'Contract',
            self::FREELANCE => 'Freelance',
            self::INTERNSHIP => 'Internship',
            self::REMOTE => 'Remote',
        };
    }

    /**
     * Get the description for the job type.
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::FULL_TIME => 'Full-time employment with standard working hours',
            self::PART_TIME => 'Part-time employment with reduced working hours',
            self::CONTRACT => 'Fixed-term contract employment',
            self::FREELANCE => 'Project-based freelance work',
            self::INTERNSHIP => 'Temporary internship position for learning',
            self::REMOTE => 'Remote work from anywhere',
        };
    }

    /**
     * Check if the job type is permanent.
     */
    public function isPermanent(): bool
    {
        return in_array($this, [self::FULL_TIME, self::PART_TIME]);
    }

    /**
     * Check if the job type is temporary.
     */
    public function isTemporary(): bool
    {
        return in_array($this, [self::CONTRACT, self::FREELANCE, self::INTERNSHIP]);
    }

    /**
     * Get job types suitable for students.
     */
    public static function getStudentFriendlyTypes(): array
    {
        return [self::PART_TIME, self::INTERNSHIP, self::FREELANCE];
    }

    /**
     * Get job types suitable for experienced professionals.
     */
    public static function getProfessionalTypes(): array
    {
        return [self::FULL_TIME, self::CONTRACT, self::FREELANCE];
    }

    /**
     * Get enum values for validation rules.
     */
    public static function getValidationRule(): string
    {
        return 'in:' . implode(',', self::values());
    }
}
