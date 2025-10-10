<?php

namespace App\Application\DTOs;

/**
 * Multi-Step Register User Data Transfer Object
 * 
 * Encapsulates data required for multi-step user registration with profile information.
 */
class MultiStepRegisterUserDTO
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $password,
        public readonly string $role = 'worker',
        public readonly ?string $phoneNumber = null,
        public readonly ?string $phoneCountryCode = null,
        public readonly ?string $highestEducation = null,
        public readonly ?string $course = null,
        public readonly ?string $specialization = null,
        public readonly ?string $instituteLocation = null,
        public readonly ?string $nationality = null,
        public readonly ?string $currentCountry = null,
        public readonly ?array $keyskills = null,
        public readonly ?string $profilePhoto = null
    ) {}

    /**
     * Create DTO from array.
     */
    public static function fromArray(array $data): self
    {
        // Parse phone number if provided
        $phoneNumber = null;
        $phoneCountryCode = null;
        
        if (isset($data['phoneNumber']) && !empty($data['phoneNumber'])) {
            $fullPhoneNumber = $data['phoneNumber'];
            
            // Handle different phone number formats
            // Special case for Yemen (+967) - 3 digit country code
            if (preg_match('/^\+967(\d{7,9})$/', $fullPhoneNumber, $matches)) {
                $phoneCountryCode = '+967';
                $phoneNumber = $matches[1];
            }
            // Special case for Saudi Arabia (+966) - 3 digit country code
            elseif (preg_match('/^\+966(\d{7,9})$/', $fullPhoneNumber, $matches)) {
                $phoneCountryCode = '+966';
                $phoneNumber = $matches[1];
            }
            // General patterns
            elseif (preg_match('/^(\+\d{1,4})(\d{7,15})$/', $fullPhoneNumber, $matches)) {
                // Format: +countrycode+number (no separators)
                $phoneCountryCode = $matches[1];
                $phoneNumber = $matches[2];
            } elseif (preg_match('/^(\+\d{1,4})[^\d]*(\d{7,15})$/', $fullPhoneNumber, $matches)) {
                // Format: +countrycode-separator-number
                $phoneCountryCode = $matches[1];
                $phoneNumber = $matches[2];
            } elseif (preg_match('/^(\d{1,4})[^\d]*(\d{7,15})$/', $fullPhoneNumber, $matches)) {
                // Format: countrycode-separator-number (no +)
                $phoneCountryCode = '+' . $matches[1];
                $phoneNumber = $matches[2];
            } else {
                // Fallback: treat the whole string as phone number
                $phoneNumber = $fullPhoneNumber;
                $phoneCountryCode = '+1'; // Default country code
            }
        }
        
        return new self(
            name: $data['name'],
            email: $data['email'],
            password: $data['password'],
            role: $data['role'] ?? 'worker',
            phoneNumber: $phoneNumber,
            phoneCountryCode: $phoneCountryCode,
            highestEducation: $data['highestEducation'] ?? null,
            course: $data['course'] ?? null,
            specialization: $data['specialization'] ?? null,
            instituteLocation: $data['instituteLocation'] ?? null,
            nationality: $data['nationality'] ?? null,
            currentCountry: $data['currentCountry'] ?? null,
            keyskills: $data['keyskills'] ?? null,
            profilePhoto: $data['profilePhoto'] ?? null
        );
    }

    /**
     * Convert to array for user creation.
     */
    public function toUserArray(): array
    {
        return [
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
            'role' => $this->role,
            'phone_number' => $this->phoneNumber,
            'phone_country_code' => $this->phoneCountryCode,
        ];
    }

    /**
     * Convert to array for worker profile creation.
     */
    public function toWorkerProfileArray(): array
    {
        return [
            'nationality' => $this->nationality,
            'current_country' => $this->currentCountry,
            'education' => $this->course,
            'highest_education' => $this->highestEducation,
            'course' => $this->course,
            'specialization' => $this->specialization,
            'institute_location' => $this->instituteLocation,
            'keyskills' => $this->keyskills,
            'skills' => $this->keyskills, // Also populate skills for compatibility
        ];
    }

    /**
     * Get profile photo data.
     */
    public function getProfilePhoto(): ?string
    {
        return $this->profilePhoto;
    }
}
