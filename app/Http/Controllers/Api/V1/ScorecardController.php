<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Services\ScorecardService;
use App\Http\Controllers\Api\V1\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScorecardController extends BaseController
{
    public function __construct(
        private readonly ScorecardService $scorecardService
    ) {}

    /**
     * Score a candidate for a job application
     * 
     * @OA\Post(
     *     path="/api/v1/applications/{application}/score",
     *     tags={"Scorecard"},
     *     summary="Score candidate for application",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="application",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Score generated successfully"
     *     )
     * )
     */
    public function scoreApplication(Request $request, int $application): JsonResponse
    {
        try {
            $score = $this->scorecardService->scoreCandidate($application);

            return $this->success([
                'score' => $score->score,
                'breakdown' => $score->breakdown,
                'summary' => $score->summary,
                'strengths' => $score->strengths,
                'weaknesses' => $score->weaknesses,
                'recommendation' => $score->recommendation,
                'score_level' => $score->score_level,
            ], 'Candidate scored successfully');
        } catch (\Exception $e) {
            return $this->error('Failed to score candidate: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * Get score for an application
     */
    public function getApplicationScore(int $application): JsonResponse
    {
        try {
            $score = $this->scorecardService->getScoreForApplication($application);

            if (!$score) {
                return $this->error('Score not found for this application', [], 404);
            }

            return $this->success([
                'score' => $score->score,
                'breakdown' => $score->breakdown,
                'summary' => $score->summary,
                'strengths' => $score->strengths,
                'weaknesses' => $score->weaknesses,
                'recommendation' => $score->recommendation,
                'score_level' => $score->score_level,
                'created_at' => $score->created_at,
            ], 'Score retrieved successfully');
        } catch (\Exception $e) {
            return $this->error('Failed to get score: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * Get all scores for a job
     */
    public function getJobScores(Request $request, int $job): JsonResponse
    {
        try {
            $scores = $this->scorecardService->getScoresForJob($job);

            return $this->success($scores, 'Scores retrieved successfully');
        } catch (\Exception $e) {
            return $this->error('Failed to get scores: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * Get score statistics for a job
     */
    public function getJobScoreStatistics(Request $request, int $job): JsonResponse
    {
        try {
            $statistics = $this->scorecardService->getJobScoreStatistics($job);

            return $this->success($statistics, 'Statistics retrieved successfully');
        } catch (\Exception $e) {
            return $this->error('Failed to get statistics: ' . $e->getMessage(), [], 500);
        }
    }
}

