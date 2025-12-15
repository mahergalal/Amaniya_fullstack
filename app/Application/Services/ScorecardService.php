<?php

namespace App\Application\Services;

use App\Domain\Entities\CandidateScore;
use App\Domain\Entities\Job;
use App\Domain\Entities\WorkerProfile;
use App\Domain\Entities\Application;
use App\Infrastructure\Services\OpenAIService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Spatie\PdfToText\Pdf;

class ScorecardService
{
    public function __construct(
        private readonly OpenAIService $openAIService
    ) {}

    /**
     * Score a candidate against a job posting
     */
    public function scoreCandidate(int $applicationId, ?int $jobId = null, ?int $workerId = null): CandidateScore
    {
        // Get application if provided
        $application = null;
        if ($applicationId) {
            $application = Application::with(['job', 'worker.workerProfile'])->findOrFail($applicationId);
            $jobId = $application->job_id;
            $workerId = $application->worker_id;
        }

        // Get job and worker profile
        $job = Job::with('company')->findOrFail($jobId);
        $workerProfile = WorkerProfile::where('user_id', $workerId)->firstOrFail();

        // Extract CV text if available
        $cvText = $this->extractCVText($workerProfile);

        // Build job requirements text
        $jobRequirements = $this->buildJobRequirementsText($job);

        // Build candidate profile text
        $candidateProfile = $this->buildCandidateProfileText($workerProfile, $cvText);

        // Get score from OpenAI
        $scoreData = $this->getScoreFromAI($jobRequirements, $candidateProfile, $job, $workerProfile);

        // Save or update score
        $score = CandidateScore::updateOrCreate(
            [
                'application_id' => $applicationId,
                'job_id' => $jobId,
                'worker_id' => $workerId,
            ],
            [
                'score' => $scoreData['score'],
                'breakdown' => $scoreData['match_breakdown'] ?? [],
                'summary' => $scoreData['summary'] ?? '',
                'strengths' => $scoreData['strengths'] ?? [],
                'weaknesses' => $scoreData['weaknesses'] ?? [],
                'recommendation' => $scoreData['recommendation'] ?? null,
                'cv_text' => $cvText ? substr($cvText, 0, 5000) : null, // Store first 5000 chars
            ]
        );

        return $score;
    }

    /**
     * Extract CV text from worker profile
     */
    private function extractCVText(WorkerProfile $profile): ?string
    {
        if (!$profile->cv_path) {
            return null;
        }

        try {
            $cvPath = Storage::disk('public')->path($profile->cv_path);
            
            if (!file_exists($cvPath)) {
                Log::warning('CV file not found', ['path' => $cvPath]);
                return null;
            }

            $pdf = new Pdf();
            $text = $pdf->setPdf($cvPath)->text();
            
            return $text ?: null;
        } catch (\Exception $e) {
            Log::error('Failed to extract CV text', [
                'error' => $e->getMessage(),
                'profile_id' => $profile->id,
            ]);
            return null;
        }
    }

    /**
     * Build job requirements text for AI analysis
     */
    private function buildJobRequirementsText(Job $job): string
    {
        $text = "Job Title: {$job->title}\n\n";
        
        if ($job->description) {
            $text .= "Description:\n{$job->description}\n\n";
        }
        
        if ($job->requirements) {
            $text .= "Requirements:\n{$job->requirements}\n\n";
        }
        
        if ($job->location) {
            $text .= "Location: {$job->location}\n";
        }
        
        if ($job->country) {
            $text .= "Country: {$job->country->value}\n";
        }
        
        if ($job->salary_min || $job->salary_max) {
            $text .= "Salary Range: ";
            if ($job->salary_min) {
                $text .= $job->salary_min;
            }
            if ($job->salary_min && $job->salary_max) {
                $text .= " - ";
            }
            if ($job->salary_max) {
                $text .= $job->salary_max;
            }
            $text .= "\n";
        }
        
        if ($job->type) {
            $text .= "Job Type: {$job->type->value}\n";
        }

        return $text;
    }

    /**
     * Build candidate profile text for AI analysis
     */
    private function buildCandidateProfileText(WorkerProfile $profile, ?string $cvText = null): string
    {
        $text = "Candidate Profile:\n\n";
        
        if ($profile->first_name || $profile->last_name) {
            $text .= "Name: {$profile->first_name} {$profile->last_name}\n";
        }
        
        if ($profile->nationality) {
            $text .= "Nationality: {$profile->nationality}\n";
        }
        
        if ($profile->country_of_residence) {
            $text .= "Current Country: {$profile->country_of_residence}\n";
        }
        
        if ($profile->profession) {
            $text .= "Profession: {$profile->profession}\n";
        }
        
        if ($profile->experience !== null) {
            $text .= "Years of Experience: {$profile->experience}\n";
        }
        
        if ($profile->keyskills && is_array($profile->keyskills) && count($profile->keyskills) > 0) {
            $text .= "Skills: " . implode(', ', $profile->keyskills) . "\n";
        }
        
        if ($profile->highest_education) {
            $text .= "Highest Education: {$profile->highest_education}\n";
        }
        
        if ($profile->course) {
            $text .= "Course: {$profile->course}\n";
        }
        
        if ($profile->specialization) {
            $text .= "Specialization: {$profile->specialization}\n";
        }
        
        if ($profile->has_driver_license !== null) {
            $text .= "Has Driver License: " . ($profile->has_driver_license ? 'Yes' : 'No') . "\n";
        }
        
        if ($profile->languages && is_array($profile->languages) && count($profile->languages) > 0) {
            $text .= "Languages: " . implode(', ', $profile->languages) . "\n";
        }
        
        if ($profile->work_experiences && is_array($profile->work_experiences) && count($profile->work_experiences) > 0) {
            $text .= "\nWork Experience:\n";
            foreach ($profile->work_experiences as $exp) {
                if (isset($exp['job_title'])) {
                    $text .= "- {$exp['job_title']}";
                    if (isset($exp['company_name'])) {
                        $text .= " at {$exp['company_name']}";
                    }
                    if (isset($exp['start_date'])) {
                        $text .= " ({$exp['start_date']}";
                        if (isset($exp['end_date'])) {
                            $text .= " - {$exp['end_date']}";
                        } else {
                            $text .= " - Present";
                        }
                        $text .= ")";
                    }
                    $text .= "\n";
                }
            }
        }
        
        if ($profile->education_records && is_array($profile->education_records) && count($profile->education_records) > 0) {
            $text .= "\nEducation:\n";
            foreach ($profile->education_records as $edu) {
                if (isset($edu['education_level'])) {
                    $text .= "- {$edu['education_level']}";
                    if (isset($edu['major'])) {
                        $text .= " in {$edu['major']}";
                    }
                    if (isset($edu['university'])) {
                        $text .= " from {$edu['university']}";
                    }
                    $text .= "\n";
                }
            }
        }
        
        if ($profile->bio) {
            $text .= "\nBio: {$profile->bio}\n";
        }
        
        // Add CV text if available (limit to first 3000 chars to avoid token limits)
        if ($cvText) {
            $text .= "\n\nCV Content:\n" . substr($cvText, 0, 3000);
        }

        return $text;
    }

    /**
     * Get score from OpenAI
     */
    private function getScoreFromAI(string $jobRequirements, string $candidateProfile, Job $job, WorkerProfile $profile): array
    {
        $prompt = $this->buildScorecardPrompt($jobRequirements, $candidateProfile, $job, $profile);

        try {
            $response = $this->openAIService->chatCompletion([
                [
                    'role' => 'user',
                    'content' => $prompt,
                ],
            ], [
                'max_tokens' => 2000,
                'temperature' => 0.3,
            ]);

            $scoreData = $this->openAIService->parseJsonResponse($response['content']);
            
            // Validate and normalize score
            if (!isset($scoreData['score']) || !is_numeric($scoreData['score'])) {
                throw new \Exception('Invalid score from AI');
            }

            $scoreData['score'] = max(0, min(100, (int) $scoreData['score']));

            return $scoreData;
        } catch (\Exception $e) {
            Log::error('Scorecard AI Error', [
                'error' => $e->getMessage(),
                'job_id' => $job->id,
                'worker_id' => $profile->user_id,
            ]);

            // Return default score on error
            return [
                'score' => 50,
                'match_breakdown' => [],
                'summary' => 'Unable to generate detailed analysis. Please review manually.',
                'strengths' => [],
                'weaknesses' => [],
                'recommendation' => 'CONSIDER',
            ];
        }
    }

    /**
     * Build scorecard prompt for OpenAI
     */
    private function buildScorecardPrompt(string $jobRequirements, string $candidateProfile, Job $job, WorkerProfile $profile): string
    {
        return "
You are an expert HR recruiter analyzing a job application.

JOB REQUIREMENTS:
{$jobRequirements}

CANDIDATE PROFILE:
{$candidateProfile}

TASK:
Analyze the candidate's profile against the job requirements and provide a comprehensive score from 0-100.

SCORING CRITERIA:
1. Experience Years Match (0-25 points)
   - Compare required years vs candidate's experience
   - Award points proportionally

2. Skills Match (0-30 points)
   - Required skills from job description
   - Candidate skills from profile
   - Award points for each matching skill

3. Language Proficiency (0-10 points)
   - Required languages (if mentioned)
   - Candidate languages

4. Location Match (0-10 points)
   - Required location: {$job->location}
   - Candidate location: {$profile->country_of_residence}
   - Award points if same country/region

5. Licenses & Certifications (0-10 points)
   - Required: Check job requirements
   - Candidate has: Driver license and other certifications

6. Education Level (0-10 points)
   - Required: Check job requirements
   - Candidate: {$profile->highest_education}

7. Overall Fit (0-5 points)
   - General alignment with job requirements

OUTPUT FORMAT (JSON ONLY):
{
  \"score\": 85,
  \"match_breakdown\": {
    \"experience_years\": 20,
    \"skills_match\": 28,
    \"language\": 8,
    \"location\": 10,
    \"licenses\": 9,
    \"education\": 7,
    \"overall_fit\": 3
  },
  \"summary\": \"Candidate has 6 years of relevant experience, matches 90% of required skills, has valid visa, and is located in the same country. Strong match overall.\",
  \"strengths\": [
    \"Strong technical skills match\",
    \"Relevant industry experience\",
    \"Valid work visa\"
  ],
  \"weaknesses\": [
    \"Slightly below required experience years\",
    \"Missing one certification\"
  ],
  \"recommendation\": \"RECOMMENDED\"
}

IMPORTANT:
- Return ONLY valid JSON, no additional text
- Score must be between 0-100
- All breakdown values must be numbers
- Recommendation must be: RECOMMENDED, CONSIDER, or NOT_RECOMMENDED
- Summary must be in Arabic or English (based on job language)
";
    }

    /**
     * Get score for an application
     */
    public function getScoreForApplication(int $applicationId): ?CandidateScore
    {
        return CandidateScore::where('application_id', $applicationId)->first();
    }

    /**
     * Get all scores for a job
     */
    public function getScoresForJob(int $jobId): array
    {
        return CandidateScore::where('job_id', $jobId)
            ->with(['worker', 'application'])
            ->orderBy('score', 'desc')
            ->get()
            ->toArray();
    }

    /**
     * Get statistics for a job's scores
     */
    public function getJobScoreStatistics(int $jobId): array
    {
        $scores = CandidateScore::where('job_id', $jobId)->get();

        if ($scores->isEmpty()) {
            return [
                'total_candidates' => 0,
                'average_score' => 0,
                'highest_score' => 0,
                'lowest_score' => 0,
                'recommended_count' => 0,
                'consider_count' => 0,
                'not_recommended_count' => 0,
            ];
        }

        return [
            'total_candidates' => $scores->count(),
            'average_score' => round($scores->avg('score'), 2),
            'highest_score' => $scores->max('score'),
            'lowest_score' => $scores->min('score'),
            'recommended_count' => $scores->where('recommendation', 'RECOMMENDED')->count(),
            'consider_count' => $scores->where('recommendation', 'CONSIDER')->count(),
            'not_recommended_count' => $scores->where('recommendation', 'NOT_RECOMMENDED')->count(),
        ];
    }
}

