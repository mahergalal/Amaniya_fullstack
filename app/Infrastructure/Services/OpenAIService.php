<?php

namespace App\Infrastructure\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class OpenAIService
{
    private string $apiKey;
    private string $model;
    private string $whisperModel;
    private int $maxTokens;
    private float $temperature;
    private int $timeout;

    public function __construct()
    {
        $this->apiKey = config('openai.api_key');
        $this->model = config('openai.model', 'gpt-4o-mini');
        $this->whisperModel = config('openai.whisper_model', 'whisper-1');
        $this->maxTokens = config('openai.max_tokens', 2000);
        $this->temperature = config('openai.temperature', 0.7);
        $this->timeout = config('openai.timeout', 60);
    }

    /**
     * Send a chat completion request to OpenAI
     */
    public function chatCompletion(array $messages, array $options = []): array
    {
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post('https://api.openai.com/v1/chat/completions', array_filter([
                    'model' => $options['model'] ?? $this->model,
                    'messages' => $messages,
                    'max_tokens' => $options['max_tokens'] ?? $this->maxTokens,
                    'temperature' => $options['temperature'] ?? $this->temperature,
                    'response_format' => isset($options['response_format']) ? $options['response_format'] : (isset($options['json_mode']) && $options['json_mode'] ? ['type' => 'json_object'] : null),
                ], fn($value) => $value !== null));

            if ($response->failed()) {
                $errorBody = $response->body();
                $errorData = $response->json();
                
                Log::error('OpenAI API Error', [
                    'status' => $response->status(),
                    'body' => $errorBody,
                    'error_data' => $errorData,
                ]);
                
                $errorMessage = 'OpenAI API request failed';
                if (isset($errorData['error']['message'])) {
                    $errorMessage .= ': ' . $errorData['error']['message'];
                } else {
                    $errorMessage .= ': ' . $errorBody;
                }
                
                throw new \Exception($errorMessage);
            }

            $data = $response->json();
            
            if (!isset($data['choices']) || empty($data['choices'])) {
                Log::error('OpenAI API Invalid Response', [
                    'response' => $data,
                ]);
                throw new \Exception('OpenAI API returned invalid response structure');
            }
            
            return [
                'content' => $data['choices'][0]['message']['content'] ?? '',
                'usage' => $data['usage'] ?? [],
            ];
        } catch (\Exception $e) {
            Log::error('OpenAI Service Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Transcribe audio using Whisper API
     */
    public function transcribeAudio($audioFile, string $language = 'ar'): string
    {
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                ])
                ->attach('file', file_get_contents($audioFile), 'audio.webm')
                ->post('https://api.openai.com/v1/audio/transcriptions', [
                    'model' => $this->whisperModel,
                    'language' => $language,
                ]);

            if ($response->failed()) {
                Log::error('OpenAI Whisper API Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new \Exception('Whisper API request failed: ' . $response->body());
            }

            $data = $response->json();
            return $data['text'] ?? '';
        } catch (\Exception $e) {
            Log::error('OpenAI Whisper Service Error', [
                'message' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Parse JSON response from OpenAI
     */
    public function parseJsonResponse(string $content): array
    {
        // Try to extract JSON from the response
        $json = json_decode($content, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            // Try to extract JSON from markdown code blocks
            if (preg_match('/```json\s*(.*?)\s*```/s', $content, $matches)) {
                $json = json_decode($matches[1], true);
            } elseif (preg_match('/```\s*(.*?)\s*```/s', $content, $matches)) {
                $json = json_decode($matches[1], true);
            }
        }

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::warning('Failed to parse OpenAI JSON response', [
                'content' => substr($content, 0, 500),
                'error' => json_last_error_msg(),
            ]);
            throw new \Exception('Invalid JSON response from OpenAI');
        }

        return $json;
    }
}

