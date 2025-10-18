<?php

namespace App\Application\DTOs;

/**
 * Create Worker Profile Data Transfer Object
 * 
 * Encapsulates data required for creating a worker profile.
 */
class CreateWorkerProfileDTO
{
    public function __construct(
        public readonly int $userId,
        public readonly ?string $nationality = null,
        public readonly ?string $profession = null,
        public readonly ?string $workerType = null,
        public readonly ?string $education = null,
        public readonly ?int $experience = null,
        public readonly ?array $skills = null,
        public readonly ?array $interests = null,
        public readonly ?string $cvPath = null
    ) {}

    /**
     * Create DTO from array.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            userId: $data['user_id'],
            nationality: $data['nationality'] ?? null,
            profession: $data['profession'] ?? null,
            workerType: $data['worker_type'] ?? null,
            education: $data['education'] ?? null,
            experience: $data['experience'] ?? null,
            skills: $data['skills'] ?? null,
            interests: $data['interests'] ?? null,
            cvPath: $data['cv_path'] ?? null
        );
    }

    /**
     * Convert to array.
     */
    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'nationality' => $this->nationality,
            'profession' => $this->profession,
            'worker_type' => $this->workerType,
            'education' => $this->education,
            'experience' => $this->experience,
            'skills' => $this->skills,
            'interests' => $this->interests,
            'cv_path' => $this->cvPath,
        ];
    }
}
