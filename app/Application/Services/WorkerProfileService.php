<?php

namespace App\Application\Services;

use App\Application\Interfaces\WorkerProfileServiceInterface;
use App\Domain\Entities\WorkerProfile;
use App\Domain\Repositories\WorkerProfileRepositoryInterface;
use App\Domain\Repositories\JobRepositoryInterface;
use App\Application\DTOs\CreateWorkerProfileDTO;
use App\Application\DTOs\UpdateWorkerProfileDTO;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Worker Profile Service
 * 
 * Handles worker profile business logic and coordinates between controllers and repositories.
 * Implements the WorkerProfileServiceInterface contract.
 */
class WorkerProfileService implements WorkerProfileServiceInterface
{
    public function __construct(
        private readonly WorkerProfileRepositoryInterface $workerProfileRepository,
        private readonly JobRepositoryInterface $jobRepository
    ) {}

    /**
     * Create a new worker profile.
     */
    public function createProfile(CreateWorkerProfileDTO $dto): WorkerProfile
    {
        try {
            DB::beginTransaction();
            
            $profile = $this->workerProfileRepository->create($dto->toArray());
            
            DB::commit();
            
            Log::info('Worker profile created successfully', [
                'profile_id' => $profile->id,
                'user_id' => $profile->user_id
            ]);
            
            return $profile;
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to create worker profile', [
                'error' => $e->getMessage(),
                'dto' => $dto->toArray()
            ]);
            
            throw $e;
        }
    }

    /**
     * Update a worker profile.
     */
    public function updateProfile(int $profileId, UpdateWorkerProfileDTO $dto): WorkerProfile
    {
        $profile = $this->workerProfileRepository->findById($profileId);
        
        if (!$profile) {
            throw new \Exception("Worker profile with ID {$profileId} not found");
        }

        try {
            DB::beginTransaction();
            
            $updatedProfile = $this->workerProfileRepository->update($profile, $dto->toArray());
            
            DB::commit();
            
            Log::info('Worker profile updated successfully', [
                'profile_id' => $updatedProfile->id,
                'changes' => $dto->toArray()
            ]);
            
            return $updatedProfile;
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to update worker profile', [
                'profile_id' => $profileId,
                'error' => $e->getMessage(),
                'dto' => $dto->toArray()
            ]);
            
            throw $e;
        }
    }

    /**
     * Get worker profile by user ID.
     */
    public function getProfileByUserId(int $userId): ?WorkerProfile
    {
        try {
            return $this->workerProfileRepository->findByUserId($userId);
        } catch (\Exception $e) {
            Log::error('Failed to get worker profile by user ID', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Get worker profile by profile ID.
     */
    public function getProfileById(int $profileId): ?WorkerProfile
    {
        try {
            return $this->workerProfileRepository->findById($profileId);
        } catch (\Exception $e) {
            Log::error('Failed to get worker profile by ID', [
                'profile_id' => $profileId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Delete a worker profile.
     */
    public function deleteProfile(int $profileId): bool
    {
        $profile = $this->workerProfileRepository->findById($profileId);
        
        if (!$profile) {
            throw new \Exception("Worker profile with ID {$profileId} not found");
        }

        try {
            DB::beginTransaction();
            
            // Delete CV file if exists
            if ($profile->cv_path) {
                Storage::disk('public')->delete($profile->cv_path);
            }
            
            $result = $this->workerProfileRepository->delete($profile);
            
            DB::commit();
            
            Log::info('Worker profile deleted successfully', [
                'profile_id' => $profileId,
                'user_id' => $profile->user_id
            ]);
            
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to delete worker profile', [
                'profile_id' => $profileId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Search worker profiles by criteria.
     */
    public function searchProfiles(array $criteria, int $perPage = 15)
    {
        try {
            // If perPage is provided, use pagination
            if ($perPage > 0) {
                return $this->workerProfileRepository->searchPaginated($criteria, $perPage);
            }
            
            return $this->workerProfileRepository->search($criteria);
        } catch (\Exception $e) {
            Log::error('Failed to search worker profiles', [
                'error' => $e->getMessage(),
                'criteria' => $criteria
            ]);
            
            throw $e;
        }
    }

    /**
     * Get matching jobs for a worker based on their skills and profession.
     */
    public function getMatchingJobs(int $userId): Collection
    {
        try {
            $profile = $this->getProfileByUserId($userId);
            
            if (!$profile) {
                return new Collection();
            }
            
            // Get skills (can be empty, we'll still match by profession)
            $skills = $profile->skills ?? [];
            
            // Get profession for category matching
            $profession = $profile->profession ?? null;
            
            return $this->jobRepository->getMatchingJobs($skills, $profession);
        } catch (\Exception $e) {
            Log::error('Failed to get matching jobs for worker', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Upload and store CV file.
     */
    public function uploadCV(int $profileId, $file): string
    {
        $profile = $this->workerProfileRepository->findById($profileId);
        
        if (!$profile) {
            throw new \Exception("Worker profile with ID {$profileId} not found");
        }

        try {
            // Delete old CV if exists
            if ($profile->cv_path) {
                Storage::disk('public')->delete($profile->cv_path);
            }

            // Store new CV
            $path = $file->store('cvs', 'public');
            
            // Update profile with new CV path
            $this->workerProfileRepository->update($profile, ['cv_path' => $path]);
            
            Log::info('Worker CV uploaded successfully', [
                'profile_id' => $profileId,
                'cv_path' => $path
            ]);
            
            return $path;
        } catch (\Exception $e) {
            Log::error('Failed to upload worker CV', [
                'profile_id' => $profileId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Upload and store profile photo.
     */
    public function uploadProfilePhoto(int $profileId, $file): string
    {
        $profile = $this->workerProfileRepository->findById($profileId);
        
        if (!$profile) {
            throw new \Exception("Worker profile with ID {$profileId} not found");
        }

        try {
            // Delete old profile photo if exists
            if ($profile->profile_photo_path) {
                Storage::disk('public')->delete($profile->profile_photo_path);
            }

            // Store new profile photo
            $path = $file->store('profile-photos', 'public');
            
            // Update profile with new photo path
            $this->workerProfileRepository->update($profile, ['profile_photo_path' => $path]);
            
            Log::info('Worker profile photo uploaded successfully', [
                'profile_id' => $profileId,
                'photo_path' => $path
            ]);
            
            return $path;
        } catch (\Exception $e) {
            Log::error('Failed to upload worker profile photo', [
                'profile_id' => $profileId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Upload and store cover photo.
     */
    public function uploadCoverPhoto(int $profileId, $file): string
    {
        $profile = $this->workerProfileRepository->findById($profileId);
        
        if (!$profile) {
            throw new \Exception("Worker profile with ID {$profileId} not found");
        }

        try {
            // Delete old cover photo if exists
            if ($profile->cover_photo_path) {
                Storage::disk('public')->delete($profile->cover_photo_path);
            }

            // Store new cover photo
            $path = $file->store('cover-photos', 'public');
            
            // Update profile with new photo path
            $this->workerProfileRepository->update($profile, ['cover_photo_path' => $path]);
            
            Log::info('Worker cover photo uploaded successfully', [
                'profile_id' => $profileId,
                'photo_path' => $path
            ]);
            
            return $path;
        } catch (\Exception $e) {
            Log::error('Failed to upload worker cover photo', [
                'profile_id' => $profileId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Add skill to worker profile.
     */
    public function addSkill(int $profileId, string $skill): WorkerProfile
    {
        $profile = $this->workerProfileRepository->findById($profileId);
        
        if (!$profile) {
            throw new \Exception("Worker profile with ID {$profileId} not found");
        }

        try {
            DB::beginTransaction();
            
            $skills = $profile->skills ?? [];
            
            // Add skill if not already present
            if (!in_array($skill, $skills)) {
                $skills[] = $skill;
                $updatedProfile = $this->workerProfileRepository->update($profile, ['skills' => $skills]);
            } else {
                $updatedProfile = $profile;
            }
            
            DB::commit();
            
            Log::info('Skill added to worker profile', [
                'profile_id' => $profileId,
                'skill' => $skill,
                'total_skills' => count($updatedProfile->skills ?? [])
            ]);
            
            return $updatedProfile;
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to add skill to worker profile', [
                'profile_id' => $profileId,
                'skill' => $skill,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Remove skill from worker profile.
     */
    public function removeSkill(int $profileId, string $skill): WorkerProfile
    {
        $profile = $this->workerProfileRepository->findById($profileId);
        
        if (!$profile) {
            throw new \Exception("Worker profile with ID {$profileId} not found");
        }

        try {
            DB::beginTransaction();
            
            $skills = $profile->skills ?? [];
            
            // Remove skill if present
            $skills = array_values(array_filter($skills, fn($s) => $s !== $skill));
            
            $updatedProfile = $this->workerProfileRepository->update($profile, ['skills' => $skills]);
            
            DB::commit();
            
            Log::info('Skill removed from worker profile', [
                'profile_id' => $profileId,
                'skill' => $skill,
                'remaining_skills' => count($updatedProfile->skills ?? [])
            ]);
            
            return $updatedProfile;
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to remove skill from worker profile', [
                'profile_id' => $profileId,
                'skill' => $skill,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }
}
