<?php

namespace App\Enums;

/**
 * Language Enum
 * 
 * Defines the languages available for worker profiles.
 * These languages help employers understand the candidate's communication capabilities.
 * 
 * @OA\Schema(
 *     schema="Language",
 *     type="string",
 *     enum={"english", "arabic", "french", "german", "spanish", "italian", "portuguese", "russian", "chinese", "japanese", "korean", "hindi", "urdu", "turkish", "dutch", "swedish", "norwegian", "danish", "finnish", "polish", "czech", "greek", "hebrew", "thai", "vietnamese", "indonesian", "malay", "tagalog", "swahili"},
 *     description="Languages for worker profiles",
 *     example="english"
 * )
 */
enum Language: string
{
    // Major International Languages
    case ENGLISH = 'english';
    case ARABIC = 'arabic';
    case FRENCH = 'french';
    case GERMAN = 'german';
    case SPANISH = 'spanish';
    case ITALIAN = 'italian';
    case PORTUGUESE = 'portuguese';
    case RUSSIAN = 'russian';
    case CHINESE = 'chinese';
    case JAPANESE = 'japanese';
    case KOREAN = 'korean';
    
    // South Asian Languages
    case HINDI = 'hindi';
    case URDU = 'urdu';
    case BENGALI = 'bengali';
    case PUNJABI = 'punjabi';
    case TAMIL = 'tamil';
    
    // Other European Languages
    case TURKISH = 'turkish';
    case DUTCH = 'dutch';
    case SWEDISH = 'swedish';
    case NORWEGIAN = 'norwegian';
    case DANISH = 'danish';
    case FINNISH = 'finnish';
    case POLISH = 'polish';
    case CZECH = 'czech';
    case GREEK = 'greek';
    case HEBREW = 'hebrew';
    
    // Southeast Asian Languages
    case THAI = 'thai';
    case VIETNAMESE = 'vietnamese';
    case INDONESIAN = 'indonesian';
    case MALAY = 'malay';
    case TAGALOG = 'tagalog';
    
    // African Languages
    case SWAHILI = 'swahili';
    case AFRIKAANS = 'afrikaans';

    /**
     * Get all language values as an array.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get the display name for the language.
     */
    public function getDisplayName(): string
    {
        return match ($this) {
            // Major International Languages
            self::ENGLISH => 'English',
            self::ARABIC => 'Arabic',
            self::FRENCH => 'French',
            self::GERMAN => 'German',
            self::SPANISH => 'Spanish',
            self::ITALIAN => 'Italian',
            self::PORTUGUESE => 'Portuguese',
            self::RUSSIAN => 'Russian',
            self::CHINESE => 'Chinese (Mandarin)',
            self::JAPANESE => 'Japanese',
            self::KOREAN => 'Korean',
            
            // South Asian Languages
            self::HINDI => 'Hindi',
            self::URDU => 'Urdu',
            self::BENGALI => 'Bengali',
            self::PUNJABI => 'Punjabi',
            self::TAMIL => 'Tamil',
            
            // Other European Languages
            self::TURKISH => 'Turkish',
            self::DUTCH => 'Dutch',
            self::SWEDISH => 'Swedish',
            self::NORWEGIAN => 'Norwegian',
            self::DANISH => 'Danish',
            self::FINNISH => 'Finnish',
            self::POLISH => 'Polish',
            self::CZECH => 'Czech',
            self::GREEK => 'Greek',
            self::HEBREW => 'Hebrew',
            
            // Southeast Asian Languages
            self::THAI => 'Thai',
            self::VIETNAMESE => 'Vietnamese',
            self::INDONESIAN => 'Indonesian',
            self::MALAY => 'Malay',
            self::TAGALOG => 'Tagalog',
            
            // African Languages
            self::SWAHILI => 'Swahili',
            self::AFRIKAANS => 'Afrikaans',
        };
    }

    /**
     * Get the description for the language.
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::ENGLISH => 'English language proficiency',
            self::ARABIC => 'Arabic language proficiency',
            self::FRENCH => 'French language proficiency',
            self::GERMAN => 'German language proficiency',
            self::SPANISH => 'Spanish language proficiency',
            self::ITALIAN => 'Italian language proficiency',
            self::PORTUGUESE => 'Portuguese language proficiency',
            self::RUSSIAN => 'Russian language proficiency',
            self::CHINESE => 'Chinese (Mandarin) language proficiency',
            self::JAPANESE => 'Japanese language proficiency',
            self::KOREAN => 'Korean language proficiency',
            self::HINDI => 'Hindi language proficiency',
            self::URDU => 'Urdu language proficiency',
            self::BENGALI => 'Bengali language proficiency',
            self::PUNJABI => 'Punjabi language proficiency',
            self::TAMIL => 'Tamil language proficiency',
            self::TURKISH => 'Turkish language proficiency',
            self::DUTCH => 'Dutch language proficiency',
            self::SWEDISH => 'Swedish language proficiency',
            self::NORWEGIAN => 'Norwegian language proficiency',
            self::DANISH => 'Danish language proficiency',
            self::FINNISH => 'Finnish language proficiency',
            self::POLISH => 'Polish language proficiency',
            self::CZECH => 'Czech language proficiency',
            self::GREEK => 'Greek language proficiency',
            self::HEBREW => 'Hebrew language proficiency',
            self::THAI => 'Thai language proficiency',
            self::VIETNAMESE => 'Vietnamese language proficiency',
            self::INDONESIAN => 'Indonesian language proficiency',
            self::MALAY => 'Malay language proficiency',
            self::TAGALOG => 'Tagalog language proficiency',
            self::SWAHILI => 'Swahili language proficiency',
            self::AFRIKAANS => 'Afrikaans language proficiency',
        };
    }

    /**
     * Get all available language options with their display names.
     */
    public static function getOptions(): array
    {
        return array_map(
            fn(self $language) => [
                'value' => $language->value,
                'label' => $language->getDisplayName(),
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

