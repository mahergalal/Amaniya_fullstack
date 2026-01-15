<?php

namespace App\Application\DTOs;

/**
 * Update Worker Profile Data Transfer Object
 * 
 * Encapsulates data required for updating a worker profile.
 */
class UpdateWorkerProfileDTO
{
    public function __construct(
        public readonly ?string $nationality = null,
        public readonly ?string $profession = null,
        public readonly ?string $workerType = null,
        public readonly ?string $education = null,
        public readonly ?int $experience = null,
        public readonly ?array $skills = null,
        public readonly ?array $interests = null,
        public readonly ?string $cvPath = null,
        public readonly ?bool $showToCompanies = null
    ) {}

    /**
     * Create DTO from array.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            nationality: $data['nationality'] ?? null,
            profession: $data['profession'] ?? null,
            workerType: $data['worker_type'] ?? null,
            education: $data['education'] ?? null,
            experience: $data['experience'] ?? null,
            skills: $data['skills'] ?? null,
            interests: $data['interests'] ?? null,
            cvPath: $data['cv_path'] ?? null,
            showToCompanies: isset($data['show_to_companies']) ? (bool)$data['show_to_companies'] : null
        );
    }

    /**
     * Convert to array (excluding null values).
     */
    public function toArray(): array
    {
        return array_filter([
            'nationality' => $this->nationality,
            'profession' => $this->profession,
            'worker_type' => $this->workerType,
            'education' => $this->education,
            'experience' => $this->experience,
            'skills' => $this->skills,
            'interests' => $this->interests,
            'cv_path' => $this->cvPath,
            'show_to_companies' => $this->showToCompanies,
        ], fn($value) => $value !== null);
    }
}
