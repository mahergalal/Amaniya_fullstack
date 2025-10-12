<?php

namespace App\Enums;

/**
 * Gender Enum
 * 
 * Defines the gender options available in user profiles.
 * This information is used for demographic purposes and profile completion.
 * 
 * @OA\Schema(
 *     schema="Gender",
 *     type="string",
 *     enum={"male", "female", "other"},
 *     description="Gender options for user profiles",
 *     example="male"
 * )
 */
enum Gender: string
{
    case MALE = 'male';
    case FEMALE = 'female';
    case OTHER = 'other';

    /**
     * Get all gender values as an array.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get the display name for the gender.
     */
    public function getDisplayName(): string
    {
        return match ($this) {
            self::MALE => 'Male',
            self::FEMALE => 'Female',
            self::OTHER => 'Other',
        };
    }

    /**
     * Get the description for the gender.
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::MALE => 'Male gender',
            self::FEMALE => 'Female gender',
            self::OTHER => 'Other gender',
        };
    }

    /**
     * Get all available gender options with their display names.
     */
    public static function getOptions(): array
    {
        return array_map(
            fn(self $gender) => [
                'value' => $gender->value,
                'label' => $gender->getDisplayName(),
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
