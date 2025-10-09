<?php

namespace App\Application\DTOs;

/**
 * Create Application Data Transfer Object
 * 
 * Encapsulates data required for creating a job application.
 */
class CreateApplicationDTO
{
    public function __construct(
        public readonly int $jobId,
        public readonly int $workerId,
        public readonly ?string $coverLetter = null,
        public readonly string $status = 'applied'
    ) {}

    /**
     * Create DTO from array.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            jobId: $data['job_id'],
            workerId: $data['worker_id'],
            coverLetter: $data['cover_letter'] ?? null,
            status: $data['status'] ?? 'applied'
        );
    }

    /**
     * Convert to array.
     */
    public function toArray(): array
    {
        return [
            'job_id' => $this->jobId,
            'worker_id' => $this->workerId,
            'cover_letter' => $this->coverLetter,
            'status' => $this->status,
        ];
    }
}
