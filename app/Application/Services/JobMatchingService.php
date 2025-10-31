<?php

namespace App\Application\Services;

use App\Domain\Entities\Job;
use App\Domain\Entities\WorkerProfile;
use App\Domain\Repositories\WorkerProfileRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Job Matching Service
 * 
 * Handles logic for finding workers whose profiles match job requirements.
 */
class JobMatchingService
{
    public function __construct(
        private readonly WorkerProfileRepositoryInterface $workerProfileRepository
    ) {}

    /**
     * Find workers whose profiles match a job.
     */
    public function findMatchingWorkers(Job $job): Collection
    {
        try {
            $criteria = [];

            // Match by category/profession
            if ($job->category) {
                $criteria['category'] = $job->category->value;
            }

            // Match by location
            if ($job->location) {
                $criteria['location'] = $job->location;
            }

            // Match by country
            if ($job->country) {
                $criteria['location'] = $job->country->value;
            }

            // Match by required skills (if job has a requirements field with skills)
            if ($job->requirements) {
                // Extract potential skills from job requirements
                $keywords = $this->extractKeywords($job->requirements . ' ' . $job->description);
                
                if (!empty($keywords)) {
                    // Search for workers with matching skills
                    $profiles = WorkerProfile::query()
                        ->where('user_id', '!=', $job->user_id) // Don't notify the job poster
                        ->get();
                    
                    $matchingProfiles = $profiles->filter(function ($profile) use ($keywords) {
                        return $this->hasMatchingSkills($profile, $keywords);
                    });
                    
                    Log::info('Job matching completed', [
                        'job_id' => $job->id,
                        'total_workers' => $profiles->count(),
                        'matched_workers' => $matchingProfiles->count()
                    ]);
                    
                    return $matchingProfiles;
                }
            }

            // If no specific criteria, get all active workers
            $profiles = WorkerProfile::query()
                ->where('user_id', '!=', $job->user_id)
                ->get();

            Log::info('Job matching completed (no specific criteria)', [
                'job_id' => $job->id,
                'matched_workers' => $profiles->count()
            ]);

            return $profiles;

        } catch (\Exception $e) {
            Log::error('Failed to find matching workers', [
                'job_id' => $job->id,
                'error' => $e->getMessage()
            ]);
            
            return new Collection();
        }
    }

    /**
     * Extract keywords from job requirements.
     */
    private function extractKeywords(string $text): array
    {
        // Simple keyword extraction
        $text = strtolower($text);
        $words = preg_split('/\W+/', $text);
        $words = array_filter($words, function($word) {
            return strlen($word) > 3; // Only words longer than 3 characters
        });
        
        return array_unique($words);
    }

    /**
     * Check if a worker profile has matching skills.
     */
    private function hasMatchingSkills(WorkerProfile $profile, array $keywords): bool
    {
        $profileText = strtolower(
            ($profile->profession ?? '') . ' ' .
            ($profile->specialization ?? '') . ' ' .
            ($profile->course ?? '') . ' ' .
            json_encode($profile->skills ?? [])
        );

        foreach ($keywords as $keyword) {
            if (str_contains($profileText, strtolower($keyword))) {
                return true;
            }
        }

        return false;
    }
}

