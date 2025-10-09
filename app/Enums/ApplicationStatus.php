<?php

namespace App\Enums;

/**
 * Application Status Enum
 * 
 * Defines the different states a job application can be in.
 * These statuses track the progress of applications through the hiring process.
 * 
 * @OA\Schema(
 *     schema="ApplicationStatus",
 *     type="string",
 *     enum={"applied", "under_review", "accepted", "rejected"},
 *     description="Status of job applications in the system",
 *     example="applied"
 * )
 */
enum ApplicationStatus: string
{
    case APPLIED = 'applied';
    case UNDER_REVIEW = 'under_review';
    case ACCEPTED = 'accepted';
    case REJECTED = 'rejected';

    /**
     * Get all application status values as an array.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get the display name for the application status.
     */
    public function getDisplayName(): string
    {
        return match ($this) {
            self::APPLIED => 'Applied',
            self::UNDER_REVIEW => 'Under Review',
            self::ACCEPTED => 'Accepted',
            self::REJECTED => 'Rejected',
        };
    }

    /**
     * Get the description for the application status.
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::APPLIED => 'Application has been submitted and is pending review',
            self::UNDER_REVIEW => 'Application is currently being reviewed by the employer',
            self::ACCEPTED => 'Application has been accepted by the employer',
            self::REJECTED => 'Application has been rejected by the employer',
        };
    }

    /**
     * Check if the application is pending.
     */
    public function isPending(): bool
    {
        return $this === self::APPLIED;
    }

    /**
     * Check if the application is in progress.
     */
    public function isInProgress(): bool
    {
        return in_array($this, [self::APPLIED, self::UNDER_REVIEW]);
    }

    /**
     * Check if the application is finalized.
     */
    public function isFinalized(): bool
    {
        return in_array($this, [self::ACCEPTED, self::REJECTED]);
    }

    /**
     * Check if the application was successful.
     */
    public function isSuccessful(): bool
    {
        return $this === self::ACCEPTED;
    }

    /**
     * Get the next possible statuses from the current status.
     */
    public function getNextPossibleStatuses(): array
    {
        return match ($this) {
            self::APPLIED => [self::UNDER_REVIEW, self::REJECTED],
            self::UNDER_REVIEW => [self::ACCEPTED, self::REJECTED],
            self::ACCEPTED, self::REJECTED => [],
        };
    }

    /**
     * Get statuses that require notification to the applicant.
     */
    public static function getNotificationRequiredStatuses(): array
    {
        return [self::UNDER_REVIEW, self::ACCEPTED, self::REJECTED];
    }

    /**
     * Get enum values for validation rules.
     */
    public static function getValidationRule(): string
    {
        return 'in:' . implode(',', self::values());
    }
}
