<?php

namespace App\Application\Services;

use App\Enums\SkilledProfessional;
use App\Enums\UnskilledWorker;
use App\Infrastructure\Services\OpenAIService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

/**
 * Service to classify professions as skilled or unskilled
 * 
 * Uses enum checking first, then falls back to AI classification
 * for professions not in the enum.
 */
class ProfessionClassificationService
{
    public function __construct(
        private readonly OpenAIService $openAIService
    ) {}

    /**
     * Determine if a profession is skilled or unskilled
     * 
     * @param string|null $profession The profession name/value
     * @return string|null 'skilled', 'unskilled', or null if profession is empty
     */
    public function classifyProfession(?string $profession): ?string
    {
        if (empty($profession)) {
            return null;
        }

        // First, check if profession is in the enums
        $enumType = $this->checkEnumProfession($profession);
        if ($enumType !== null) {
            return $enumType;
        }

        // If not in enum, use AI to classify
        return $this->classifyWithAI($profession);
    }

    /**
     * Check if profession exists in skilled or unskilled enums
     * 
     * @param string $profession
     * @return string|null 'skilled', 'unskilled', or null if not found
     */
    private function checkEnumProfession(string $profession): ?string
    {
        // Normalize profession for comparison
        $normalizedProfession = strtolower(trim($profession));
        
        // Check skilled professionals
        $skilledValues = SkilledProfessional::values();
        foreach ($skilledValues as $value) {
            if (strtolower($value) === $normalizedProfession) {
                return 'skilled';
            }
        }

        // Check unskilled workers
        $unskilledValues = UnskilledWorker::values();
        foreach ($unskilledValues as $value) {
            if (strtolower($value) === $normalizedProfession) {
                return 'unskilled';
            }
        }

        // Also check by label (human-readable format)
        $skilledOptions = SkilledProfessional::getOptions();
        foreach ($skilledOptions as $option) {
            if (strtolower($option['label']) === $normalizedProfession || 
                strtolower($option['value']) === $normalizedProfession) {
                return 'skilled';
            }
        }

        $unskilledOptions = UnskilledWorker::getOptions();
        foreach ($unskilledOptions as $option) {
            if (strtolower($option['label']) === $normalizedProfession || 
                strtolower($option['value']) === $normalizedProfession) {
                return 'unskilled';
            }
        }

        return null;
    }

    /**
     * Use AI to classify a profession that's not in the enum
     * 
     * @param string $profession
     * @return string 'skilled' or 'unskilled'
     */
    private function classifyWithAI(string $profession): string
    {
        // Use cache to avoid repeated AI calls for the same profession
        $cacheKey = 'profession_classification_' . md5(strtolower($profession));
        
        try {
            return Cache::remember($cacheKey, now()->addDays(30), function () use ($profession) {
                try {
                    // Get examples of skilled and unskilled professions for context
                    $skilledExamples = $this->getSkilledExamples();
                    $unskilledExamples = $this->getUnskilledExamples();

                    $prompt = "Classify the following profession as either 'skilled' or 'unskilled' based on typical job market standards.

Profession to classify: {$profession}

Examples of SKILLED professions (require specialized knowledge, education, or training):
" . implode(', ', array_slice($skilledExamples, 0, 20)) . "

Examples of UNSKILLED professions (entry-level, manual labor, minimal formal education):
" . implode(', ', array_slice($unskilledExamples, 0, 20)) . "

Consider:
- Skilled: Requires specialized knowledge, professional training, higher education, certifications, or technical expertise
- Unskilled: Entry-level positions, manual labor, minimal training required, basic tasks

Return ONLY one word: either 'skilled' or 'unskilled'. No explanation, just the classification.";

                    $response = $this->openAIService->chatCompletion([
                        [
                            'role' => 'user',
                            'content' => $prompt,
                        ],
                    ], [
                        'max_tokens' => 10,
                        'temperature' => 0.3,
                    ]);

                    $classification = strtolower(trim($response['content'] ?? ''));
                    
                    // Validate response
                    if (in_array($classification, ['skilled', 'unskilled'])) {
                        return $classification;
                    }

                    // Default to unskilled if AI response is unclear
                    Log::warning('AI profession classification unclear', [
                        'profession' => $profession,
                        'response' => $classification,
                    ]);
                    
                    return 'unskilled';
                } catch (\Exception $e) {
                    Log::error('AI profession classification failed', [
                        'profession' => $profession,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                    
                    // Default to unskilled on error
                    return 'unskilled';
                }
            });
        } catch (\Exception $e) {
            // If cache fails or any other error, log and return default
            Log::error('Profession classification service error', [
                'profession' => $profession,
                'error' => $e->getMessage(),
            ]);
            
            // Default to unskilled on any error
            return 'unskilled';
        }
    }

    /**
     * Get examples of skilled professions for AI context
     */
    private function getSkilledExamples(): array
    {
        $options = SkilledProfessional::getOptions();
        return array_map(fn($opt) => $opt['label'], array_slice($options, 0, 50));
    }

    /**
     * Get examples of unskilled professions for AI context
     */
    private function getUnskilledExamples(): array
    {
        $options = UnskilledWorker::getOptions();
        return array_map(fn($opt) => $opt['label'], array_slice($options, 0, 50));
    }

    /**
     * Batch classify multiple professions (useful for migrations or bulk updates)
     * 
     * @param array $professions
     * @return array ['profession' => 'skilled'|'unskilled']
     */
    public function batchClassify(array $professions): array
    {
        $results = [];
        
        foreach ($professions as $profession) {
            $results[$profession] = $this->classifyProfession($profession);
        }
        
        return $results;
    }
}

