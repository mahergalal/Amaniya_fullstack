<?php

namespace App\Enums;

/**
 * Education Level Enum
 * 
 * Defines the different education levels available for worker profiles.
 * These levels help employers understand the candidate's educational background.
 * 
 * @OA\Schema(
 *     schema="EducationLevel",
 *     type="string",
 *     enum={"high_school", "diploma", "associate", "bachelor", "master", "phd", "certification", "bootcamp", "self_taught"},
 *     description="Education levels for worker profiles",
 *     example="bachelor"
 * )
 */
enum EducationLevel: string
{
    case HIGH_SCHOOL = 'high_school';
    case DIPLOMA = 'diploma';
    case ASSOCIATE = 'associate';
    case BACHELOR = 'bachelor';
    case MASTER = 'master';
    case PHD = 'phd';
    case CERTIFICATION = 'certification';
    case BOOTCAMP = 'bootcamp';
    case SELF_TAUGHT = 'self_taught';

    /**
     * Get all education level values as an array.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get the display name for the education level.
     */
    public function getDisplayName(): string
    {
        return match ($this) {
            self::HIGH_SCHOOL => 'High School',
            self::DIPLOMA => 'Diploma',
            self::ASSOCIATE => 'Associate Degree',
            self::BACHELOR => 'Bachelor\'s Degree',
            self::MASTER => 'Master\'s Degree',
            self::PHD => 'PhD',
            self::CERTIFICATION => 'Professional Certification',
            self::BOOTCAMP => 'Bootcamp',
            self::SELF_TAUGHT => 'Self-Taught',
        };
    }

    /**
     * Get the description for the education level.
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::HIGH_SCHOOL => 'High school diploma or equivalent',
            self::DIPLOMA => 'Professional diploma or certificate program',
            self::ASSOCIATE => 'Associate degree (2-year program)',
            self::BACHELOR => 'Bachelor\'s degree (4-year undergraduate program)',
            self::MASTER => 'Master\'s degree (graduate program)',
            self::PHD => 'Doctor of Philosophy (doctoral degree)',
            self::CERTIFICATION => 'Professional certification in specific field',
            self::BOOTCAMP => 'Intensive coding bootcamp or training program',
            self::SELF_TAUGHT => 'Self-directed learning and skill development',
        };
    }

    /**
     * Get the education level order (higher numbers = higher education).
     */
    public function getLevelOrder(): int
    {
        return match ($this) {
            self::HIGH_SCHOOL => 1,
            self::DIPLOMA => 2,
            self::ASSOCIATE => 3,
            self::BACHELOR => 4,
            self::MASTER => 5,
            self::PHD => 6,
            self::CERTIFICATION => 2,
            self::BOOTCAMP => 3,
            self::SELF_TAUGHT => 1,
        };
    }

    /**
     * Check if this education level is higher than another.
     */
    public function isHigherThan(EducationLevel $other): bool
    {
        return $this->getLevelOrder() > $other->getLevelOrder();
    }

    /**
     * Get university-level education levels.
     */
    public static function getUniversityLevels(): array
    {
        return [self::ASSOCIATE, self::BACHELOR, self::MASTER, self::PHD];
    }

    /**
     * Get alternative education levels (non-traditional).
     */
    public static function getAlternativeLevels(): array
    {
        return [self::CERTIFICATION, self::BOOTCAMP, self::SELF_TAUGHT];
    }

    /**
     * Get all available education levels with their display names and descriptions.
     */
    public static function getOptions(): array
    {
        return array_map(
            fn(self $level) => [
                'value' => $level->value,
                'label' => $level->getDisplayName(),
                'description' => $level->getDescription(),
                'order' => $level->getLevelOrder(),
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
