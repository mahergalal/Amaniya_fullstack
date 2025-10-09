<?php

namespace App\Enums;

/**
 * Job Status Enum
 * 
 * Defines the different states a job posting can be in.
 * These statuses control job visibility and application acceptance.
 * 
 * @OA\Schema(
 *     schema="JobStatus",
 *     type="string",
 *     enum={"active", "inactive", "closed"},
 *     description="Status of job postings in the system",
 *     example="active"
 * )
 */
enum JobStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case CLOSED = 'closed';

    /**
     * Get all job status values as an array.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get the display name for the job status.
     */
    public function getDisplayName(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::INACTIVE => 'Inactive',
            self::CLOSED => 'Closed',
        };
    }

    /**
     * Get the description for the job status.
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::ACTIVE => 'Job is actively accepting applications',
            self::INACTIVE => 'Job is temporarily not accepting applications',
            self::CLOSED => 'Job is permanently closed and not accepting applications',
        };
    }

    /**
     * Check if the job is accepting applications.
     */
    public function isAcceptingApplications(): bool
    {
        return $this === self::ACTIVE;
    }

    /**
     * Check if the job is visible to users.
     */
    public function isVisible(): bool
    {
        return $this === self::ACTIVE;
    }

    /**
     * Get statuses that allow new applications.
     */
    public static function getApplicationAcceptingStatuses(): array
    {
        return [self::ACTIVE];
    }

    /**
     * Get statuses that are visible in job listings.
     */
    public static function getVisibleStatuses(): array
    {
        return [self::ACTIVE];
    }

    /**
     * Get enum values for validation rules.
     */
    public static function getValidationRule(): string
    {
        return 'in:' . implode(',', self::values());
    }
}
