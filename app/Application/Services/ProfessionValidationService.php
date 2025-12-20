<?php

namespace App\Application\Services;

use App\Enums\SkilledProfessional;
use App\Enums\UnskilledWorker;
use App\Infrastructure\Services\OpenAIService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

/**
 * Service to validate and correct profession names using AI
 */
class ProfessionValidationService
{
    public function __construct(
        private readonly OpenAIService $openAIService
    ) {}

    /**
     * Validate and correct profession spelling/format
     * 
     * @param string $profession The profession entered by user
     * @return array ['is_valid' => bool, 'is_profession' => bool, 'corrected' => string|null, 'message' => string|null]
     */
    public function validateProfession(string $profession): array
    {
        if (empty($profession)) {
            return [
                'is_valid' => false,
                'is_profession' => false,
                'corrected' => null,
                'message' => 'Profession cannot be empty'
            ];
        }

        // First check if it's in the enum (exact match)
        $enumCheck = $this->checkEnumProfession($profession);
        if ($enumCheck['found']) {
            return [
                'is_valid' => true,
                'is_profession' => true,
                'corrected' => $enumCheck['value'],
                'message' => null
            ];
        }

        // Use AI to validate and correct
        return $this->validateWithAI($profession);
    }

    /**
     * Check if profession exists in enums
     */
    private function checkEnumProfession(string $profession): array
    {
        $normalized = strtolower(trim($profession));
        
        // Check skilled professionals
        $skilledOptions = SkilledProfessional::getOptions();
        foreach ($skilledOptions as $option) {
            $labelLower = strtolower($option['label']);
            $valueLower = strtolower($option['value']);
            
            if ($labelLower === $normalized || $valueLower === $normalized) {
                return ['found' => true, 'value' => $option['value']];
            }
        }

        // Check unskilled workers
        $unskilledOptions = UnskilledWorker::getOptions();
        foreach ($unskilledOptions as $option) {
            $labelLower = strtolower($option['label']);
            $valueLower = strtolower($option['value']);
            
            if ($labelLower === $normalized || $valueLower === $normalized) {
                return ['found' => true, 'value' => $option['value']];
            }
        }

        return ['found' => false, 'value' => null];
    }

    /**
     * Use AI to validate profession
     */
    private function validateWithAI(string $profession): array
    {
        $cacheKey = 'profession_validation_' . md5(strtolower($profession));
        
        try {
            return Cache::remember($cacheKey, now()->addDays(7), function () use ($profession) {
                // Get examples of professions for context
                $skilledExamples = $this->getSkilledExamples();
                $unskilledExamples = $this->getUnskilledExamples();

                $prompt = "Analyze the following text and determine:
1. Is it a valid profession/occupation/job title?
2. If it's a profession but has spelling errors, provide the corrected spelling
3. If it's not a profession, indicate that

Text to analyze: \"{$profession}\"

Examples of valid professions:
" . implode(', ', array_slice($skilledExamples, 0, 30)) . "
" . implode(', ', array_slice($unskilledExamples, 0, 30)) . "

Return a JSON response with this exact structure:
{
  \"is_profession\": true/false,
  \"corrected_spelling\": \"corrected profession name or null\",
  \"message\": \"brief explanation or null\"
}

If it's a valid profession (even with minor spelling errors), set is_profession to true.
If it's clearly not a profession (e.g., 'apple', 'car', 'hello'), set is_profession to false.
If spelling needs correction, provide the corrected_spelling.
Return ONLY valid JSON, no additional text.";

                $response = $this->openAIService->chatCompletion([
                    [
                        'role' => 'user',
                        'content' => $prompt,
                    ],
                ], [
                    'max_tokens' => 200,
                    'temperature' => 0.3,
                    'json_mode' => true,
                ]);

                $content = $response['content'] ?? '{}';
                $result = json_decode($content, true);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    // Try to parse manually if JSON parsing fails
                    $result = $this->parseResponse($content);
                }

                $isProfession = $result['is_profession'] ?? false;
                $corrected = $result['corrected_spelling'] ?? null;
                $message = $result['message'] ?? null;

                if (!$isProfession) {
                    return [
                        'is_valid' => false,
                        'is_profession' => false,
                        'corrected' => null,
                        'message' => $message ?: "The text you entered does not appear to be a profession. Please enter a valid job title or occupation."
                    ];
                }

                // If corrected spelling provided, use it
                if ($corrected && strtolower($corrected) !== strtolower($profession)) {
                    return [
                        'is_valid' => true,
                        'is_profession' => true,
                        'corrected' => $corrected,
                        'message' => $message ?: "Did you mean: {$corrected}?"
                    ];
                }

                return [
                    'is_valid' => true,
                    'is_profession' => true,
                    'corrected' => null,
                    'message' => null
                ];
            });
        } catch (\Exception $e) {
            Log::error('AI profession validation failed', [
                'profession' => $profession,
                'error' => $e->getMessage(),
            ]);
            
            // On error, assume it's valid (don't block user)
            return [
                'is_valid' => true,
                'is_profession' => true,
                'corrected' => null,
                'message' => null
            ];
        }
    }

    /**
     * Parse AI response if JSON parsing fails
     */
    private function parseResponse(string $content): array
    {
        // Try to extract JSON from response
        if (preg_match('/\{[^}]+\}/', $content, $matches)) {
            $json = json_decode($matches[0], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $json;
            }
        }

        // Fallback: try to infer from text
        $contentLower = strtolower($content);
        $isProfession = !(
            strpos($contentLower, 'not a profession') !== false ||
            strpos($contentLower, 'not a valid') !== false ||
            strpos($contentLower, 'is not') !== false
        );

        return [
            'is_profession' => $isProfession,
            'corrected_spelling' => null,
            'message' => null
        ];
    }

    /**
     * Get examples of skilled professions
     */
    private function getSkilledExamples(): array
    {
        $options = SkilledProfessional::getOptions();
        return array_map(fn($opt) => $opt['label'], array_slice($options, 0, 50));
    }

    /**
     * Get examples of unskilled professions
     */
    private function getUnskilledExamples(): array
    {
        $options = UnskilledWorker::getOptions();
        return array_map(fn($opt) => $opt['label'], array_slice($options, 0, 50));
    }
}

