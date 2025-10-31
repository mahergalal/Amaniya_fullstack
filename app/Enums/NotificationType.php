<?php

namespace App\Enums;

/**
 * Notification Type Enum
 * 
 * Defines the different types of notifications that can be sent to users.
 * These types help categorize notifications and determine their behavior.
 * 
 * @OA\Schema(
 *     schema="NotificationType",
 *     type="string",
 *     enum={"welcome", "job_application", "application_status_update", "new_job_posting", "job_closed", "system_maintenance"},
 *     description="Types of notifications in the system",
 *     example="job_application"
 * )
 */
enum NotificationType: string
{
    case WELCOME = 'welcome';
    case JOB_APPLICATION = 'job_application';
    case APPLICATION_STATUS_UPDATE = 'application_status_update';
    case NEW_JOB_POSTING = 'new_job_posting';
    case JOB_MATCH = 'job_match';
    case JOB_CLOSED = 'job_closed';
    case SYSTEM_MAINTENANCE = 'system_maintenance';

    /**
     * Get all notification type values as an array.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get the display name for the notification type.
     */
    public function getDisplayName(): string
    {
        return match ($this) {
            self::WELCOME => 'Welcome',
            self::JOB_APPLICATION => 'Job Application',
            self::APPLICATION_STATUS_UPDATE => 'Application Status Update',
            self::NEW_JOB_POSTING => 'New Job Posting',
            self::JOB_MATCH => 'Job Match',
            self::JOB_CLOSED => 'Job Closed',
            self::SYSTEM_MAINTENANCE => 'System Maintenance',
        };
    }

    /**
     * Get the description for the notification type.
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::WELCOME => 'Welcome notification sent to new users',
            self::JOB_APPLICATION => 'Notification when a new job application is received',
            self::APPLICATION_STATUS_UPDATE => 'Notification when application status changes',
            self::NEW_JOB_POSTING => 'Notification about new job opportunities',
            self::JOB_MATCH => 'Notification when a new job matches worker profile',
            self::JOB_CLOSED => 'Notification when a job posting is closed',
            self::SYSTEM_MAINTENANCE => 'System maintenance and update notifications',
        };
    }

    /**
     * Get the default title for the notification type.
     */
    public function getDefaultTitle(): string
    {
        return match ($this) {
            self::WELCOME => 'Welcome to Amaniya!',
            self::JOB_APPLICATION => 'New Job Application',
            self::APPLICATION_STATUS_UPDATE => 'Application Status Update',
            self::NEW_JOB_POSTING => 'New Job Opportunity',
            self::JOB_MATCH => 'New Job Match',
            self::JOB_CLOSED => 'Job Posting Closed',
            self::SYSTEM_MAINTENANCE => 'System Maintenance Notice',
        };
    }

    /**
     * Get the default message template for the notification type.
     */
    public function getDefaultMessage(): string
    {
        return match ($this) {
            self::WELCOME => 'Welcome to our platform! Start exploring job opportunities and building your career.',
            self::JOB_APPLICATION => 'A new application has been submitted for your job posting.',
            self::APPLICATION_STATUS_UPDATE => 'Your job application status has been updated.',
            self::NEW_JOB_POSTING => 'A new job that matches your profile has been posted.',
            self::JOB_MATCH => 'A new job matches your skills and preferences.',
            self::JOB_CLOSED => 'The job you applied to has been closed.',
            self::SYSTEM_MAINTENANCE => 'Scheduled system maintenance will occur tonight.',
        };
    }

    /**
     * Get the priority level for the notification type.
     */
    public function getPriority(): string
    {
        return match ($this) {
            self::WELCOME => 'high',
            self::JOB_APPLICATION => 'medium',
            self::APPLICATION_STATUS_UPDATE => 'high',
            self::NEW_JOB_POSTING => 'medium',
            self::JOB_CLOSED => 'low',
            self::SYSTEM_MAINTENANCE => 'high',
        };
    }

    /**
     * Check if the notification type is high priority.
     */
    public function isHighPriority(): bool
    {
        return $this->getPriority() === 'high';
    }

    /**
     * Check if the notification type requires immediate attention.
     */
    public function requiresImmediateAttention(): bool
    {
        return in_array($this, [
            self::APPLICATION_STATUS_UPDATE,
            self::SYSTEM_MAINTENANCE,
            self::WELCOME
        ]);
    }

    /**
     * Get notification types that are sent to workers.
     */
    public static function getWorkerNotificationTypes(): array
    {
        return [
            self::WELCOME,
            self::APPLICATION_STATUS_UPDATE,
            self::NEW_JOB_POSTING,
            self::JOB_CLOSED,
            self::SYSTEM_MAINTENANCE,
        ];
    }

    /**
     * Get notification types that are sent to company admins.
     */
    public static function getCompanyAdminNotificationTypes(): array
    {
        return [
            self::WELCOME,
            self::JOB_APPLICATION,
            self::SYSTEM_MAINTENANCE,
        ];
    }

    /**
     * Get all available notification types with their details.
     */
    public static function getOptions(): array
    {
        return array_map(
            fn(self $type) => [
                'value' => $type->value,
                'label' => $type->getDisplayName(),
                'description' => $type->getDescription(),
                'priority' => $type->getPriority(),
                'default_title' => $type->getDefaultTitle(),
            ],
            self::cases()
        );
    }

    /**
     * Get enum values for validation rules.
     */
    public static function getValidationRule(): string
    {
        return 'in:' . implode(',', self::values());
    }
}
