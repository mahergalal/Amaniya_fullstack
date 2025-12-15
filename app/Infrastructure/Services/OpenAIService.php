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
        
        // Validate API key is set
        if (empty($this->apiKey)) {
            Log::error('OpenAI API key is not configured. Please set OPENAI_API_KEY in your .env file.');
            throw new \Exception('OpenAI API key is not configured. Please check your .env file.');
        }
        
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
     * Extract text from a file and send to OpenAI for parsing.
     * Supports PDF, Word (DOCX), and text files.
     * Uses OpenAI Vision API for PDFs and Chat Completions for text-based files.
     */
    public function chatWithFile(string $filePath, string $fileName, string $prompt): string
    {
        try {
            $mimeType = mime_content_type($filePath);
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            // Determine file type and extract text accordingly
            if ($fileExtension === 'pdf' || $mimeType === 'application/pdf') {
                return $this->processPDFWithVision($filePath, $prompt);
            } elseif (in_array($fileExtension, ['doc', 'docx']) || 
                     in_array($mimeType, ['application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])) {
                return $this->processWordFile($filePath, $prompt);
            } else {
                // Text files (txt, rtf, etc.) - read directly
                return $this->processTextFile($filePath, $prompt);
            }
        } catch (\Exception $e) {
            Log::error('OpenAI File Chat Service Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Process PDF file by extracting basic text and sending to OpenAI
     * Uses a lightweight text extractor (no external binaries) + Chat Completions
     */
    private function processPDFWithVision(string $filePath, string $prompt): string
    {
        try {
            // Method 1: Try to extract basic text from PDF first (fallback)
            // Then use Chat Completions with the extracted text
            // This works without external libraries for simple PDFs
            
            $pdfText = $this->extractBasicTextFromPDF($filePath);
            $pdfText = $this->sanitizeTextForJson($pdfText);
            
            // If we got meaningful text, use it with Chat Completions (same approach as chatbot)
            if (!empty(trim($pdfText)) && strlen($pdfText) > 50) {
                // Limit CV text to reduce token usage (first 3000 characters should be enough)
                $limitedText = mb_substr($pdfText, 0, 3000);
                if (strlen($pdfText) > 3000) {
                    $limitedText .= "\n\n[CV content truncated for efficiency...]";
                }
                
                $messages = [
                    [
                        'role' => 'system',
                        'content' => 'You are an expert CV parser. Extract structured information from CV text and return ONLY valid JSON, no additional text or explanation.',
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt . "\n\nCV Content:\n" . $limitedText,
                    ],
                ];

                // Use same approach as chatbot - simple chatCompletion without response_format
                // Use smaller max_tokens to reduce cost
                $result = $this->chatCompletion($messages, [
                    'max_tokens' => 1500, // Reduced to save tokens
                    'temperature' => 0.3, // Lower temperature for more consistent JSON
                ]);

                return $result['content'] ?? '';
            }
            
            // Fallback: If text extraction failed, try uploading file to OpenAI
            // Note: This requires the file to be processed by OpenAI's file processing service
            throw new \Exception('Could not extract text from PDF. Please ensure the PDF contains readable text.');
            
        } catch (\Exception $e) {
            Log::error('PDF Processing Error', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Extract basic text from PDF using simple pattern matching
     * This is a fallback method that works for simple text-based PDFs
     */
    private function extractBasicTextFromPDF(string $filePath): string
    {
        try {
            $pdfContent = file_get_contents($filePath);
            
            // Simple text extraction from PDF
            // PDFs contain text in streams, we'll try to extract readable text
            // This is a basic approach that works for simple PDFs
            
            // Remove PDF binary data and extract text patterns
            $text = preg_replace('/[\x00-\x08\x0B-\x0C\x0E-\x1F\x7F]/', '', $pdfContent);
            
            // Extract text between common PDF text operators
            preg_match_all('/\((.*?)\)/s', $text, $matches);
            $extractedText = implode(' ', $matches[1] ?? []);
            
            // Also try to extract text from streams
            preg_match_all('/stream\s*(.*?)\s*endstream/is', $text, $streamMatches);
            if (!empty($streamMatches[1])) {
                foreach ($streamMatches[1] as $stream) {
                    $decoded = @gzuncompress($stream);
                    if ($decoded !== false) {
                        $extractedText .= ' ' . $decoded;
                    } else {
                        // Try to extract readable text from stream
                        $readable = preg_replace('/[^\x20-\x7E\n\r]/', '', $stream);
                        $extractedText .= ' ' . $readable;
                    }
                }
            }
            
            // Clean up the extracted text
            $extractedText = preg_replace('/\s+/', ' ', $extractedText);
            $extractedText = trim($extractedText);
            
            return $extractedText;
        } catch (\Exception $e) {
            Log::warning('Basic PDF text extraction failed', [
                'error' => $e->getMessage(),
            ]);
            return '';
        }
    }

    /**
     * Process Word file (DOCX) by extracting text and sending to OpenAI
     */
    private function processWordFile(string $filePath, string $prompt): string
    {
        try {
            // Extract text from Word file
            // Using simple XML parsing for DOCX files
            $text = $this->extractTextFromDocx($filePath);

            $text = $this->sanitizeTextForJson($text);
            
            if (empty(trim($text))) {
                throw new \Exception('Could not extract text from Word document');
            }

            // Limit text to reduce token usage (first 3000 characters should be enough)
            $limitedText = mb_substr($text, 0, 3000);
            if (strlen($text) > 3000) {
                $limitedText .= "\n\n[CV content truncated for efficiency...]";
            }
            
            // Send extracted text to OpenAI Chat Completions (same approach as chatbot)
            $messages = [
                [
                    'role' => 'system',
                    'content' => 'You are an expert CV parser. Extract structured information from CV text and return ONLY valid JSON, no additional text or explanation.',
                ],
                [
                    'role' => 'user',
                    'content' => $prompt . "\n\nCV Content:\n" . $limitedText,
                ],
            ];

            // Use same approach as chatbot - simple chatCompletion without response_format
            // Use smaller max_tokens to reduce cost
            $result = $this->chatCompletion($messages, [
                'max_tokens' => 1500, // Reduced to save tokens
                'temperature' => 0.3, // Lower temperature for more consistent JSON
            ]);

            return $result['content'] ?? '';
        } catch (\Exception $e) {
            Log::error('Word File Processing Error', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Process text file by reading content and sending to OpenAI
     */
    private function processTextFile(string $filePath, string $prompt): string
    {
        try {
            $text = file_get_contents($filePath);

            $text = $this->sanitizeTextForJson($text);
            
            if (empty(trim($text))) {
                throw new \Exception('Text file is empty');
            }

            // Limit text to reduce token usage (first 3000 characters should be enough)
            $limitedText = mb_substr($text, 0, 3000);
            if (strlen($text) > 3000) {
                $limitedText .= "\n\n[CV content truncated for efficiency...]";
            }
            
            // Send text to OpenAI Chat Completions (same approach as chatbot)
            $messages = [
                [
                    'role' => 'system',
                    'content' => 'You are an expert CV parser. Extract structured information from CV text and return ONLY valid JSON, no additional text or explanation.',
                ],
                [
                    'role' => 'user',
                    'content' => $prompt . "\n\nCV Content:\n" . $limitedText,
                ],
            ];

            // Use same approach as chatbot - simple chatCompletion without response_format
            // Use smaller max_tokens to reduce cost
            $result = $this->chatCompletion($messages, [
                'max_tokens' => 1500, // Reduced to save tokens
                'temperature' => 0.3, // Lower temperature for more consistent JSON
            ]);

            return $result['content'] ?? '';
        } catch (\Exception $e) {
            Log::error('Text File Processing Error', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Extract text from DOCX file using simple XML parsing
     */
    private function extractTextFromDocx(string $filePath): string
    {
        try {
            // DOCX files are ZIP archives containing XML files
            $zip = new \ZipArchive();
            
            if ($zip->open($filePath) !== true) {
                throw new \Exception('Could not open DOCX file');
            }

            $text = '';
            
            // Read the main document XML
            if ($zip->locateName('word/document.xml') !== false) {
                $xmlContent = $zip->getFromName('word/document.xml');
                
                // Remove XML tags and extract text
                $xmlContent = preg_replace('/<[^>]+>/', ' ', $xmlContent);
                $xmlContent = preg_replace('/\s+/', ' ', $xmlContent);
                $text = trim($xmlContent);
            }

            $zip->close();

            return $text;
        } catch (\Exception $e) {
            Log::error('DOCX Text Extraction Error', [
                'error' => $e->getMessage(),
            ]);
            throw new \Exception('Failed to extract text from Word document: ' . $e->getMessage());
        }
    }

    /**
     * Ensure text is valid UTF-8 and safe to JSON-encode for OpenAI
     */
    private function sanitizeTextForJson(?string $text): string
    {
        if ($text === null) {
            return '';
        }

        // Normalize line endings
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        // Remove control characters except newline/tab
        $text = preg_replace('/[^\P{C}\n\t]/u', ' ', $text) ?? $text;

        // Ensure UTF-8 encoding, strip/replace invalid sequences
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
        }

        // As a final safeguard, remove any remaining invalid UTF-8 bytes
        $text = iconv('UTF-8', 'UTF-8//IGNORE', $text) ?: $text;

        // Collapse excessive whitespace
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;

        return trim($text);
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

