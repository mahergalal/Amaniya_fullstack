<?php

namespace App\Enums;

/**
 * Professional Level Enum
 * 
 * Defines the different professional experience levels for job seekers.
 * These levels help match candidates with appropriate job opportunities.
 * 
 * @OA\Schema(
 *     schema="ProfessionalLevel",
 *     type="string",
 *     enum={"entry", "junior", "mid_level", "senior", "lead", "executive"},
 *     description="Professional experience levels for job seekers",
 *     example="mid_level"
 * )
 */
enum ProfessionalLevel: string
{
    case ENTRY = 'entry';
    case JUNIOR = 'junior';
    case MID_LEVEL = 'mid_level';
    case SENIOR = 'senior';
    case LEAD = 'lead';
    case EXECUTIVE = 'executive';

    /**
     * Get all professional level values as an array.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get the display name for the professional level.
     */
    public function getDisplayName(): string
    {
        return match ($this) {
            self::ENTRY => 'Entry Level',
            self::JUNIOR => 'Junior',
            self::MID_LEVEL => 'Mid-Level',
            self::SENIOR => 'Senior',
            self::LEAD => 'Lead',
            self::EXECUTIVE => 'Executive',
        };
    }

    /**
     * Get the description for the professional level.
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::ENTRY => '0-1 years of experience, fresh graduates or career changers',
            self::JUNIOR => '1-3 years of experience, learning and growing in the role',
            self::MID_LEVEL => '3-5 years of experience, competent and independent',
            self::SENIOR => '5-8 years of experience, expert in the field',
            self::LEAD => '8+ years of experience, leads teams and projects',
            self::EXECUTIVE => '10+ years of experience, strategic leadership role',
        };
    }

    /**
     * Get the experience range for the professional level.
     */
    public function getExperienceRange(): string
    {
        return match ($this) {
            self::ENTRY => '0-1 years',
            self::JUNIOR => '1-3 years',
            self::MID_LEVEL => '3-5 years',
            self::SENIOR => '5-8 years',
            self::LEAD => '8+ years',
            self::EXECUTIVE => '10+ years',
        };
    }

    /**
     * Get the level order (higher numbers = higher level).
     */
    public function getLevelOrder(): int
    {
        return match ($this) {
            self::ENTRY => 1,
            self::JUNIOR => 2,
            self::MID_LEVEL => 3,
            self::SENIOR => 4,
            self::LEAD => 5,
            self::EXECUTIVE => 6,
        };
    }

    /**
     * Check if this professional level is higher than another.
     */
    public function isHigherThan(ProfessionalLevel $other): bool
    {
        return $this->getLevelOrder() > $other->getLevelOrder();
    }

    /**
     * Check if this professional level is lower than another.
     */
    public function isLowerThan(ProfessionalLevel $other): bool
    {
        return $this->getLevelOrder() < $other->getLevelOrder();
    }

    /**
     * Get junior levels (entry and junior).
     */
    public static function getJuniorLevels(): array
    {
        return [self::ENTRY, self::JUNIOR];
    }

    /**
     * Get senior levels (senior, lead, executive).
     */
    public static function getSeniorLevels(): array
    {
        return [self::SENIOR, self::LEAD, self::EXECUTIVE];
    }

    /**
     * Get leadership levels (lead and executive).
     */
    public static function getLeadershipLevels(): array
    {
        return [self::LEAD, self::EXECUTIVE];
    }

    /**
     * Get all available professional levels with their details.
     */
    public static function getOptions(): array
    {
        return array_map(
            fn(self $level) => [
                'value' => $level->value,
                'label' => $level->getDisplayName(),
                'description' => $level->getDescription(),
                'experience_range' => $level->getExperienceRange(),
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
