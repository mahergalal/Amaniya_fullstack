<?php

namespace App\Application\Services;

use App\Infrastructure\Services\OpenAIService;
use App\Domain\Entities\Job;
use App\Domain\Entities\WorkerProfile;
use App\Domain\Entities\Application;
use Illuminate\Support\Facades\Log;

class JobMatchScoreService
{
    public function __construct(
        private readonly OpenAIService $openAIService
    ) {}

    /**
     * Calculate and save AI-powered match score for an application
     * 
     * @param Application $application
     * @param bool $forceRecalculate Force recalculation even if score exists
     * @return array Returns match score (0-100) and detailed breakdown
     */
    public function calculateAndSaveMatchScore(Application $application, bool $forceRecalculate = false): array
    {
        // Check if score already exists and is recent (not older than 7 days)
        if (!$forceRecalculate && $application->match_score && $application->match_score_calculated_at) {
            $daysSinceCalculation = $application->match_score_calculated_at->diffInDays(now());
            
            // If score is less than 7 days old, return cached score
            if ($daysSinceCalculation < 7) {
                Log::info('Using cached match score', [
                    'application_id' => $application->id,
                    'calculated_at' => $application->match_score_calculated_at,
                    'days_old' => $daysSinceCalculation,
                ]);
                return $application->match_score;
            }
        }

        // Calculate new score
        $matchScore = $this->calculateMatchScore(
            $application->job,
            $application->workerProfile
        );

        // Save to database
        $application->update([
            'match_score' => $matchScore,
            'match_score_calculated_at' => now(),
        ]);

        Log::info('Match score calculated and saved', [
            'application_id' => $application->id,
            'match_score' => $matchScore['overall_score'],
        ]);

        return $matchScore;
    }

    /**
     * Calculate AI-powered match score between a job and worker profile
     * 
     * @param Job $job
     * @param WorkerProfile $workerProfile
     * @return array Returns match score (0-100) and detailed breakdown
     */
    public function calculateMatchScore(Job $job, WorkerProfile $workerProfile): array
    {
        try {
            // Set a timeout to prevent hanging requests
            set_time_limit(30); // 30 seconds max for this calculation
            
            // Prepare job data
            $jobData = [
                'title' => $job->title,
                'description' => $job->description ?? '',
                'requirements' => $job->requirements ?? '',
                'location' => $job->location ?? '',
                'country' => $job->country?->value ?? '',
                'city' => $job->city ?? '',
                'type' => $job->type?->value ?? '',
                'category' => $job->category?->value ?? '',
                'salary_min' => $job->salary_min,
                'salary_max' => $job->salary_max,
            ];

            // Prepare worker profile data
            $workerData = [
                'first_name' => $workerProfile->first_name ?? '',
                'last_name' => $workerProfile->last_name ?? '',
                'profession' => $workerProfile->profession ?? '',
                'experience' => $workerProfile->experience ?? 0,
                'education' => $workerProfile->education ?? $workerProfile->highest_education ?? '',
                'course' => $workerProfile->course ?? '',
                'specialization' => $workerProfile->specialization ?? '',
                'skills' => $workerProfile->skills ?? [],
                'keyskills' => $workerProfile->keyskills ?? [],
                'languages' => $workerProfile->languages ?? [],
                'nationality' => $workerProfile->nationality ?? '',
                'country_of_residence' => $workerProfile->country_of_residence ?? '',
                'city' => $workerProfile->city ?? '',
                'bio' => $workerProfile->bio ?? '',
                'work_experiences' => $workerProfile->work_experiences ?? [],
                'education_records' => $workerProfile->education_records ?? [],
                'desired_job_titles' => $workerProfile->desired_job_titles ?? [],
                'desired_countries' => $workerProfile->desired_countries ?? [],
            ];

            // Create comprehensive prompt for AI analysis
            $prompt = $this->createMatchAnalysisPrompt($jobData, $workerData);

            // Get AI analysis
            $messages = [
                [
                    'role' => 'system',
                    'content' => 'You are an expert HR recruiter and job matching specialist. Analyze job requirements against worker profiles and provide a comprehensive match score with detailed breakdown. Return ONLY valid JSON.',
                ],
                [
                    'role' => 'user',
                    'content' => $prompt,
                ],
            ];

            // Use shorter timeout for match score calculation
            $result = $this->openAIService->chatCompletion($messages, [
                'max_tokens' => 2000,
                'temperature' => 0.3,
                'json_mode' => true,
                'timeout' => 20, // 20 seconds timeout
            ]);

            $content = $result['content'] ?? '';
            
            // Parse JSON response
            $matchData = $this->openAIService->parseJsonResponse($content);

            // Validate and normalize the response
            $matchScore = $this->normalizeMatchScore($matchData);

            Log::info('AI Match Score Calculated', [
                'job_id' => $job->id,
                'worker_id' => $workerProfile->user_id,
                'match_score' => $matchScore['overall_score'],
            ]);

            return $matchScore;

        } catch (\Exception $e) {
            Log::error('AI Match Score Calculation Error', [
                'job_id' => $job->id,
                'worker_id' => $workerProfile->user_id ?? null,
                'error' => $e->getMessage(),
            ]);

            // Return fallback score if AI fails
            return $this->calculateFallbackScore($job, $workerProfile);
        }
    }

    /**
     * Create comprehensive prompt for AI analysis
     */
    private function createMatchAnalysisPrompt(array $jobData, array $workerData): string
    {
        $jobSkills = $this->extractSkillsFromText($jobData['description'] . ' ' . $jobData['requirements']);
        $workerSkills = array_merge($workerData['skills'] ?? [], $workerData['keyskills'] ?? []);

        return "
Analyze the match between this JOB POSTING and WORKER PROFILE. Calculate a comprehensive match score (0-100) based on multiple factors.

JOB POSTING:
- Title: {$jobData['title']}
- Description: {$jobData['description']}
- Requirements: {$jobData['requirements']}
- Location: {$jobData['location']}
- Country: {$jobData['country']}
- City: {$jobData['city']}
- Job Type: {$jobData['type']}
- Category: {$jobData['category']}
- Salary Range: \${$jobData['salary_min']} - \${$jobData['salary_max']}

WORKER PROFILE:
- Name: {$workerData['first_name']} {$workerData['last_name']}
- Profession: {$workerData['profession']}
- Experience: {$workerData['experience']} years
- Education: {$workerData['education']}
- Course/Specialization: {$workerData['course']} / {$workerData['specialization']}
- Skills: " . implode(', ', $workerSkills) . "
- Languages: " . implode(', ', $workerData['languages'] ?? []) . "
- Nationality: {$workerData['nationality']}
- Current Location: {$workerData['country_of_residence']}, {$workerData['city']}
- Bio: {$workerData['bio']}
- Desired Job Titles: " . implode(', ', $workerData['desired_job_titles'] ?? []) . "
- Desired Countries: " . implode(', ', $workerData['desired_countries'] ?? []) . "

Work Experience: " . json_encode($workerData['work_experiences'] ?? []) . "
Education Records: " . json_encode($workerData['education_records'] ?? []) . "

ANALYSIS REQUIREMENTS:
1. Skills Match (30%): Compare required skills from job with worker's skills
2. Experience Match (20%): Compare required experience with worker's experience
3. Education Match (15%): Compare education requirements with worker's education
4. Location Match (10%): Check if worker's location/preferences match job location
5. Profession Match (10%): Check if worker's profession aligns with job category
6. Job Type Match (5%): Check if worker prefers this job type
7. Salary Expectations (5%): Check if job salary meets worker expectations (if available)
8. Overall Fit (5%): General compatibility based on bio, work experience, and other factors

OUTPUT FORMAT (JSON ONLY):
{
  \"overall_score\": <number 0-100>,
  \"breakdown\": {
    \"skills_match\": {
      \"score\": <number 0-100>,
      \"matched_skills\": [\"<skill1>\", \"<skill2>\"],
      \"missing_skills\": [\"<skill1>\", \"<skill2>\"],
      \"explanation\": \"<brief explanation>\"
    },
    \"experience_match\": {
      \"score\": <number 0-100>,
      \"explanation\": \"<brief explanation>\"
    },
    \"education_match\": {
      \"score\": <number 0-100>,
      \"explanation\": \"<brief explanation>\"
    },
    \"location_match\": {
      \"score\": <number 0-100>,
      \"explanation\": \"<brief explanation>\"
    },
    \"profession_match\": {
      \"score\": <number 0-100>,
      \"explanation\": \"<brief explanation>\"
    },
    \"job_type_match\": {
      \"score\": <number 0-100>,
      \"explanation\": \"<brief explanation>\"
    },
    \"salary_match\": {
      \"score\": <number 0-100>,
      \"explanation\": \"<brief explanation>\"
    },
    \"overall_fit\": {
      \"score\": <number 0-100>,
      \"explanation\": \"<brief explanation>\"
    }
  },
  \"summary\": \"<overall assessment in 2-3 sentences>\",
  \"strengths\": [\"<strength1>\", \"<strength2>\"],
  \"weaknesses\": [\"<weakness1>\", \"<weakness2>\"],
  \"recommendation\": \"<strong_match|good_match|moderate_match|weak_match>\"
}

IMPORTANT:
- Return ONLY valid JSON, no markdown, no code blocks
- Calculate scores accurately based on actual data comparison
- Be thorough in skill matching (check synonyms, related terms)
- Consider worker's work experience when evaluating skills
- Be realistic - not every match needs to be 90%+
- Use null for missing data, but still calculate partial scores
";
    }

    /**
     * Extract skills from job text
     */
    private function extractSkillsFromText(string $text): array
    {
        // Common technical skills keywords
        $skillKeywords = [
            'php', 'laravel', 'javascript', 'typescript', 'react', 'angular', 'vue', 'node',
            'python', 'java', 'c++', 'c#', '.net', 'ruby', 'go', 'rust',
            'mysql', 'postgresql', 'mongodb', 'redis', 'sql',
            'aws', 'azure', 'gcp', 'docker', 'kubernetes', 'ci/cd',
            'git', 'agile', 'scrum', 'api', 'rest', 'graphql',
            'html', 'css', 'sass', 'less', 'bootstrap', 'tailwind',
            'machine learning', 'ai', 'data science', 'analytics',
            'project management', 'leadership', 'communication',
        ];

        $text = strtolower($text);
        $foundSkills = [];

        foreach ($skillKeywords as $skill) {
            if (str_contains($text, $skill)) {
                $foundSkills[] = $skill;
            }
        }

        return $foundSkills;
    }

    /**
     * Normalize and validate match score response
     */
    private function normalizeMatchScore(array $matchData): array
    {
        // Ensure overall_score is between 0-100
        $overallScore = isset($matchData['overall_score']) 
            ? max(0, min(100, (int)$matchData['overall_score']))
            : 0;

        // Ensure breakdown scores are valid
        $breakdown = $matchData['breakdown'] ?? [];
        foreach ($breakdown as $key => $value) {
            if (isset($value['score'])) {
                $breakdown[$key]['score'] = max(0, min(100, (int)$value['score']));
            }
        }

        return [
            'overall_score' => $overallScore,
            'breakdown' => $breakdown,
            'summary' => $matchData['summary'] ?? 'Match analysis completed',
            'strengths' => $matchData['strengths'] ?? [],
            'weaknesses' => $matchData['weaknesses'] ?? [],
            'recommendation' => $matchData['recommendation'] ?? 'moderate_match',
        ];
    }

    /**
     * Calculate fallback score if AI fails
     */
    private function calculateFallbackScore(Job $job, WorkerProfile $workerProfile): array
    {
        $score = 0;
        $breakdown = [];

        // Basic skill matching
        $jobText = strtolower(($job->description ?? '') . ' ' . ($job->requirements ?? ''));
        $workerSkills = array_map('strtolower', $workerProfile->skills ?? []);
        $matchingSkills = 0;
        foreach ($workerSkills as $skill) {
            if (str_contains($jobText, $skill)) {
                $matchingSkills++;
            }
        }
        $skillsScore = count($workerSkills) > 0 ? ($matchingSkills / count($workerSkills)) * 100 : 0;
        $breakdown['skills_match'] = ['score' => round($skillsScore), 'explanation' => 'Basic skill matching'];
        $score += $skillsScore * 0.3;

        // Experience match
        $expScore = 50; // Default
        if ($workerProfile->experience) {
            $expScore = min(100, ($workerProfile->experience / 5) * 100);
        }
        $breakdown['experience_match'] = ['score' => round($expScore), 'explanation' => 'Experience level check'];
        $score += $expScore * 0.2;

        // Education match
        $eduScore = 50;
        $breakdown['education_match'] = ['score' => $eduScore, 'explanation' => 'Education check'];
        $score += $eduScore * 0.15;

        // Location match
        $locScore = 50;
        $breakdown['location_match'] = ['score' => $locScore, 'explanation' => 'Location check'];
        $score += $locScore * 0.1;

        // Profession match
        $profScore = 50;
        $breakdown['profession_match'] = ['score' => $profScore, 'explanation' => 'Profession check'];
        $score += $profScore * 0.1;

        // Other factors
        $breakdown['job_type_match'] = ['score' => 50, 'explanation' => 'Job type check'];
        $breakdown['salary_match'] = ['score' => 50, 'explanation' => 'Salary check'];
        $breakdown['overall_fit'] = ['score' => 50, 'explanation' => 'Overall compatibility'];
        $score += 50 * 0.15;

        return [
            'overall_score' => min(100, round($score)),
            'breakdown' => $breakdown,
            'summary' => 'Match score calculated using fallback method',
            'strengths' => [],
            'weaknesses' => [],
            'recommendation' => $score >= 70 ? 'good_match' : ($score >= 50 ? 'moderate_match' : 'weak_match'),
        ];
    }
}

