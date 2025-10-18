<?php

namespace App\Application\Interfaces;

use App\Domain\Entities\WorkerProfile;
use App\Application\DTOs\CreateWorkerProfileDTO;
use App\Application\DTOs\UpdateWorkerProfileDTO;
use Illuminate\Database\Eloquent\Collection;

/**
 * Worker Profile Service Interface
 * 
 * Defines the contract for worker profile business operations.
 */
interface WorkerProfileServiceInterface
{
    /**
     * Create a new worker profile.
     */
    public function createProfile(CreateWorkerProfileDTO $dto): WorkerProfile;

    /**
     * Update a worker profile.
     */
    public function updateProfile(int $profileId, UpdateWorkerProfileDTO $dto): WorkerProfile;

    /**
     * Get worker profile by user ID.
     */
    public function getProfileByUserId(int $userId): ?WorkerProfile;

    /**
     * Get worker profile by profile ID.
     */
    public function getProfileById(int $profileId): ?WorkerProfile;

    /**
     * Delete a worker profile.
     */
    public function deleteProfile(int $profileId): bool;

    /**
     * Search worker profiles by criteria.
     */
    public function searchProfiles(array $criteria, int $perPage = 15);

    /**
     * Get matching jobs for a worker based on their skills.
     */
    public function getMatchingJobs(int $userId): Collection;

    /**
     * Upload and store CV file.
     */
    public function uploadCV(int $profileId, $file): string;

    /**
     * Add skill to worker profile.
     */
    public function addSkill(int $profileId, string $skill): WorkerProfile;

    /**
     * Remove skill from worker profile.
     */
    public function removeSkill(int $profileId, string $skill): WorkerProfile;
}
