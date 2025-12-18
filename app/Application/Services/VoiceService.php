<?php

namespace App\Application\Services;

use App\Infrastructure\Services\OpenAIService;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\UploadedFile;

class VoiceService
{
    public function __construct(
        private readonly OpenAIService $openAIService
    ) {}

    /**
     * Convert speech to text and extract structured data
     */
    public function speechToText(UploadedFile $audioFile, string $language = 'auto'): array
    {
        try {
            // Transcribe audio to text
            // If language is 'auto', pass null to let Whisper auto-detect
            $transcribedText = $this->openAIService->transcribeAudio(
                $audioFile->getRealPath(),
                $language === 'auto' ? null : $language
            );

            if (empty($transcribedText)) {
                return [
                    'text' => '',
                    'extracted_data' => [],
                ];
            }

            // Extract structured data from transcribed text
            $extractedData = $this->extractDataFromText($transcribedText);

            return [
                'text' => $transcribedText,
                'extracted_data' => $extractedData,
            ];
        } catch (\Exception $e) {
            Log::error('Voice Service Error', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Extract structured data from transcribed text using GPT
     */
    private function extractDataFromText(string $text): array
    {
        $prompt = "
Extract the following information from the transcribed audio text:

TRANSCRIBED TEXT: {$text}

Extract and return JSON with:
- name (split into first_name and last_name if possible)
- profession (if mentioned)
- nationality (if mentioned)
- phone_number (if mentioned)
- any other relevant registration information

Return JSON format:
{
  \"first_name\": \"<extracted first name or null>\",
  \"last_name\": \"<extracted last name or null>\",
  \"profession\": \"<extracted profession or null>\",
  \"nationality\": \"<extracted nationality or null>\",
  \"phone_number\": \"<extracted phone or null>\",
  \"raw_text\": \"{$text}\"
}

Return ONLY valid JSON, no additional text.
";

        try {
            $response = $this->openAIService->chatCompletion([
                [
                    'role' => 'user',
                    'content' => $prompt,
                ],
            ], [
                'max_tokens' => 500,
                'temperature' => 0.3,
            ]);

            $extractedData = $this->openAIService->parseJsonResponse($response['content']);
            
            return $extractedData;
        } catch (\Exception $e) {
            Log::warning('Failed to extract data from voice text', [
                'error' => $e->getMessage(),
            ]);
            
            // Return basic structure if extraction fails
            return [
                'first_name' => null,
                'last_name' => null,
                'profession' => null,
                'nationality' => null,
                'phone_number' => null,
                'raw_text' => $text,
            ];
        }
    }
}

