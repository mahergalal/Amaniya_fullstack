<?php

namespace App\Application\DTOs;

use App\Enums\UserStatus;

/**
 * Multi-Step Register User Data Transfer Object
 * 
 * Encapsulates data required for multi-step user registration with profile information.
 */
class MultiStepRegisterUserDTO
{
    public function __construct(
        public readonly string $first_name,
        public readonly string $last_name,
        public readonly string $email,
        public readonly ?string $password = null,
        public readonly string $role = 'worker',
        public readonly ?string $phoneNumber = null,
        public readonly ?string $phoneCountryCode = null,
        public readonly ?string $birth_date = null,
        public readonly ?string $gender = null,
        public readonly ?string $highestEducation = null,
        public readonly ?string $course = null,
        public readonly ?string $specialization = null,
        public readonly ?string $instituteLocation = null,
        public readonly ?array $education_records = null,
        public readonly ?int $experience = null,
        public readonly ?array $work_experience = null,
        public readonly ?string $nationality = null,
        public readonly ?string $currentCountry = null,
        public readonly ?string $profession = null,
        public readonly ?bool $has_driver_license = null,
        public readonly ?array $keyskills = null,
        public readonly ?array $interests = null,
        public readonly ?array $languages = null,
        public readonly ?string $bio = null,
        public readonly ?array $desired_job_titles = null,
        public readonly ?array $desired_countries = null,
        public readonly mixed $profilePhoto = null,
        public readonly bool $complete_profile_later = false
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
            first_name: $data['first_name'],
            last_name: $data['last_name'],
            email: $data['email'],
            password: $data['password'] ?? null,
            role: $data['role'] ?? 'worker',
            phoneNumber: $phoneNumber,
            phoneCountryCode: $phoneCountryCode,
            birth_date: $data['birth_date'] ?? null,
            gender: $data['gender'] ?? null,
            highestEducation: $data['highestEducation'] ?? null,
            course: $data['course'] ?? null,
            specialization: $data['specialization'] ?? null,
            instituteLocation: $data['instituteLocation'] ?? null,
            education_records: $data['education_records'] ?? null,
            experience: $data['experience'] ?? null,
            work_experience: $data['work_experience'] ?? null,
            nationality: $data['nationality'] ?? null,
            currentCountry: $data['currentCountry'] ?? null,
            profession: $data['profession'] ?? null,
            has_driver_license: isset($data['has_driver_license']) ? (bool) $data['has_driver_license'] : null,
            keyskills: $data['keyskills'] ?? null,
            interests: $data['interests'] ?? null,
            languages: $data['languages'] ?? null,
            bio: $data['bio'] ?? null,
            desired_job_titles: $data['desired_job_titles'] ?? null,
            desired_countries: $data['desired_countries'] ?? null,
            profilePhoto: $data['profilePhoto'] ?? null,
            complete_profile_later: (bool) ($data['complete_profile_later'] ?? false)
        );
    }

    /**
     * Convert to array for user creation.
     */
    public function toUserArray(): array
    {
        $name = trim($this->first_name . ' ' . $this->last_name);
        $data = [
            'name' => $name,
            'email' => $this->email,
            'role' => $this->role,
            'phone_number' => $this->phoneNumber,
            'phone_country_code' => $this->phoneCountryCode,
            // Always activate accounts created via multi-step registration.
            // Admins can still deactivate later if needed.
            'status' => UserStatus::ACTIVE->value,
        ];
        
        // Only include password if it's provided (not for Google OAuth)
        if ($this->password) {
            $data['password'] = $this->password;
        }
        
        return $data;
    }

    /**
     * Convert to array for worker profile creation.
     */
    public function toWorkerProfileArray(): array
    {
        return [
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'birth_date' => $this->birth_date,
            'gender' => $this->gender,
            'phone_number' => $this->phoneNumber,
            'phone_country_code' => $this->phoneCountryCode,
            'nationality' => $this->nationality,
            'country_of_residence' => $this->currentCountry,
            'profession' => $this->profession,
            'has_driver_license' => $this->has_driver_license,
            'education' => $this->course,
            'highest_education' => $this->highestEducation,
            'course' => $this->course,
            'specialization' => $this->specialization,
            'institute_location' => $this->instituteLocation,
            'education_records' => $this->education_records ?? [],
            'experience' => $this->experience ?? 0,
            'work_experiences' => $this->work_experience ?? [],
            'keyskills' => $this->keyskills ?? [],
            'skills' => $this->keyskills ?? [], // Also populate skills for compatibility
            'interests' => $this->interests ?? [],
            'languages' => $this->languages ?? [],
            'bio' => $this->bio,
            'desired_job_titles' => $this->desired_job_titles ?? [],
            'desired_countries' => $this->desired_countries ?? [],
            'show_to_companies' => true,
        ];
    }

    /**
     * Get profile photo data.
     */
    public function getProfilePhoto(): mixed
    {
        return $this->profilePhoto;
    }
}
