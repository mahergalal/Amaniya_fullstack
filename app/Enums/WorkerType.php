<?php

namespace App\Enums;

/**
 * Worker Type Enum
 * 
 * Defines the different types of workers in the system.
 * This categorizes workers based on their employment status and work arrangement.
 * 
 * @OA\Schema(
 *     schema="WorkerType",
 *     type="string",
 *     enum={"employee", "contractor", "freelancer", "consultant", "intern", "student"},
 *     description="Types of workers in the system",
 *     example="employee"
 * )
 */
enum WorkerType: string
{
    case EMPLOYEE = 'employee';
    case CONTRACTOR = 'contractor';
    case FREELANCER = 'freelancer';
    case CONSULTANT = 'consultant';
    case INTERN = 'intern';
    case STUDENT = 'student';

    /**
     * Get all worker type values as an array.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get the display name for the worker type.
     */
    public function getDisplayName(): string
    {
        return match ($this) {
            self::EMPLOYEE => 'Employee',
            self::CONTRACTOR => 'Contractor',
            self::FREELANCER => 'Freelancer',
            self::CONSULTANT => 'Consultant',
            self::INTERN => 'Intern',
            self::STUDENT => 'Student',
        };
    }

    /**
     * Get the description for the worker type.
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::EMPLOYEE => 'Full-time or part-time employee with regular employment contract',
            self::CONTRACTOR => 'Independent contractor working on specific projects or tasks',
            self::FREELANCER => 'Self-employed worker providing services to multiple clients',
            self::CONSULTANT => 'Expert consultant providing specialized advice and services',
            self::INTERN => 'Temporary intern gaining practical experience in the field',
            self::STUDENT => 'Student seeking part-time work or internship opportunities',
        };
    }

    /**
     * Check if the worker type is permanent.
     */
    public function isPermanent(): bool
    {
        return $this === self::EMPLOYEE;
    }

    /**
     * Check if the worker type is temporary.
     */
    public function isTemporary(): bool
    {
        return in_array($this, [self::CONTRACTOR, self::FREELANCER, self::CONSULTANT, self::INTERN]);
    }

    /**
     * Check if the worker type is independent.
     */
    public function isIndependent(): bool
    {
        return in_array($this, [self::CONTRACTOR, self::FREELANCER, self::CONSULTANT]);
    }

    /**
     * Check if the worker type is for learning/development.
     */
    public function isLearning(): bool
    {
        return in_array($this, [self::INTERN, self::STUDENT]);
    }

    /**
     * Get worker types suitable for experienced professionals.
     */
    public static function getProfessionalTypes(): array
    {
        return [self::EMPLOYEE, self::CONTRACTOR, self::FREELANCER, self::CONSULTANT];
    }

    /**
     * Get worker types suitable for students or entry-level.
     */
    public static function getEntryLevelTypes(): array
    {
        return [self::INTERN, self::STUDENT];
    }

    /**
     * Get all available worker types with their details.
     */
    public static function getOptions(): array
    {
        return array_map(
            fn(self $type) => [
                'value' => $type->value,
                'label' => $type->getDisplayName(),
                'description' => $type->getDescription(),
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
