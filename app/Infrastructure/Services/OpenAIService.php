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
                    'response_format' => isset($options['response_format']) 
                        ? $options['response_format'] 
                        : (isset($options['json_mode']) && $options['json_mode'] 
                            ? ['type' => 'json_object'] 
                            : null),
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
    public function transcribeAudio($audioFile, ?string $language = null): string
    {
        try {
            $params = [
                'model' => $this->whisperModel,
            ];
            
            // Only include language parameter if specified (null means auto-detect)
            if ($language !== null) {
                $params['language'] = $language;
            }
            
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                ])
                ->attach('file', file_get_contents($audioFile), 'audio.webm')
                ->post('https://api.openai.com/v1/audio/transcriptions', $params);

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
                return $this->processPDFWithVision($filePath, $fileName, $prompt);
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
     * Process PDF file by uploading directly to OpenAI using Assistants API
     * This sends the PDF directly to OpenAI and lets it extract all data
     */
    private function processPDFWithVision(string $filePath, string $fileName, string $prompt): string
    {
        try {
            Log::info('Processing PDF with OpenAI - Direct Upload', [
                'file_path' => $filePath,
                'file_name' => $fileName,
                'file_size' => filesize($filePath),
            ]);

            // Step 1: Upload PDF file to OpenAI Files API
            $fileId = $this->uploadFileToOpenAI($filePath, $fileName);
            
            if (empty($fileId)) {
                throw new \Exception('Failed to upload PDF file to OpenAI');
            }

            Log::info('PDF uploaded to OpenAI', ['file_id' => $fileId]);

            // Step 2: Wait for file to be processed (OpenAI needs to process the file)
            $this->waitForFileProcessing($fileId);

            // Step 3: Use Assistants API or Chat Completions with file
            // For PDFs, we'll use the file content directly with chat completions
            $messages = [
                [
                    'role' => 'system',
                    'content' => 'You are an expert CV/resume parser. Extract ALL available information from the CV document and return ONLY valid JSON. Do not include any explanations, markdown formatting, or code blocks - just return the raw JSON object.',
                ],
                [
                    'role' => 'user',
                    'content' => $prompt . "\n\nPlease read the entire CV document attached and extract ALL available information. Return ONLY the JSON object with all extracted data.",
                ],
            ];

            // Use gpt-4o which supports file reading via Assistants API
            // We'll use the file_id in the request
            $result = $this->chatCompletionWithFile($messages, $fileId, [
                'model' => 'gpt-4o',
                'max_tokens' => 4000,
                'temperature' => 0.2,
                'json_mode' => true,
            ]);

            $content = $result['content'] ?? '';

            // Step 4: Delete the uploaded file from OpenAI (cleanup)
            try {
                $this->deleteFileFromOpenAI($fileId);
            } catch (\Exception $e) {
                Log::warning('Failed to delete uploaded file from OpenAI', [
                    'file_id' => $fileId,
                    'error' => $e->getMessage(),
                ]);
            }

            Log::info('OpenAI CV Parse Response', [
                'response_length' => strlen($content),
                'preview' => substr($content, 0, 500) . '...',
            ]);

            return $content;

        } catch (\Exception $e) {
            Log::error('PDF Processing Error (OpenAI Direct)', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Upload file to OpenAI's file API
     */
    private function uploadFileToOpenAI(string $filePath, string $originalFileName): ?string
    {
        try {
            // Ensure the filename has the correct extension
            // OpenAI requires the file to have a valid extension (pdf, docx, etc.)
            $fileExtension = strtolower(pathinfo($originalFileName, PATHINFO_EXTENSION));
            
            // If no extension or invalid extension, default to pdf
            if (empty($fileExtension) || !in_array($fileExtension, ['pdf', 'doc', 'docx', 'txt'])) {
                $fileExtension = 'pdf';
                $originalFileName = pathinfo($originalFileName, PATHINFO_FILENAME) . '.pdf';
            }
            
            $fileContent = file_get_contents($filePath);
            
            Log::info('Uploading file to OpenAI', [
                'original_filename' => $originalFileName,
                'file_size' => strlen($fileContent),
                'extension' => $fileExtension,
            ]);

            $response = Http::timeout($this->timeout * 3) // Longer timeout for file uploads
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                ])
                ->attach('file', $fileContent, $originalFileName)
                ->post('https://api.openai.com/v1/files', [
                    'purpose' => 'assistants',
                ]);

            if ($response->failed()) {
                $errorBody = $response->body();
                Log::error('OpenAI File Upload Error', [
                    'status' => $response->status(),
                    'body' => $errorBody,
                ]);
                throw new \Exception('Failed to upload file to OpenAI: ' . $errorBody);
            }

            $data = $response->json();
            return $data['id'] ?? null;

        } catch (\Exception $e) {
            Log::error('File Upload to OpenAI Error', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Wait for OpenAI to process the uploaded file
     */
    private function waitForFileProcessing(string $fileId, int $maxWaitSeconds = 60): void
    {
        $startTime = time();
        $maxWait = $startTime + $maxWaitSeconds;

        while (time() < $maxWait) {
            $status = $this->getFileStatus($fileId);
            
            if ($status === 'processed') {
                Log::info('File processed by OpenAI', ['file_id' => $fileId]);
                return;
            }
            
            if ($status === 'error') {
                throw new \Exception('OpenAI failed to process the uploaded file');
            }

            // Wait 2 seconds before checking again
            sleep(2);
        }

        throw new \Exception('File processing timeout - OpenAI took too long to process the file');
    }

    /**
     * Get file processing status from OpenAI
     */
    private function getFileStatus(string $fileId): string
    {
        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                ])
                ->get("https://api.openai.com/v1/files/{$fileId}");

            if ($response->failed()) {
                return 'error';
            }

            $data = $response->json();
            return $data['status'] ?? 'unknown';

        } catch (\Exception $e) {
            Log::warning('Failed to get file status', [
                'file_id' => $fileId,
                'error' => $e->getMessage(),
            ]);
            return 'error';
        }
    }

    /**
     * Chat completion with file attachment using Assistants API approach
     * We'll create a thread, attach the file, and get the response
     */
    private function chatCompletionWithFile(array $messages, string $fileId, array $options = []): array
    {
        try {
            // Use Assistants API to read the file
            // Step 1: Create an assistant
            $assistantId = $this->createAssistantForFileReading($options);
            
            // Step 2: Create a thread
            $threadId = $this->createThread();
            
            // Step 3: Add message with file to thread
            $this->addMessageToThread($threadId, end($messages)['content'], $fileId);
            
            // Step 4: Run the assistant
            $runId = $this->runAssistant($threadId, $assistantId);
            
            // Step 5: Wait for completion and get response
            $this->waitForRunCompletion($threadId, $runId);
            
            // Step 6: Get the response
            $content = $this->getThreadMessages($threadId);
            
            // Step 7: Cleanup - delete assistant and thread
            try {
                $this->deleteAssistant($assistantId);
                $this->deleteThread($threadId);
            } catch (\Exception $e) {
                Log::warning('Failed to cleanup assistant/thread', ['error' => $e->getMessage()]);
            }
            
            return [
                'content' => $content,
                'usage' => [],
            ];

        } catch (\Exception $e) {
            Log::error('OpenAI Chat Completion with File Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Create an assistant for file reading
     */
    private function createAssistantForFileReading(array $options): string
    {
        $response = Http::timeout(30)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
                'OpenAI-Beta' => 'assistants=v2',
            ])
            ->post('https://api.openai.com/v1/assistants', [
                'model' => $options['model'] ?? 'gpt-4o',
                'name' => 'CV Parser',
                'instructions' => 'You are an expert CV/resume parser. Extract ALL available information from CV documents and return ONLY valid JSON.',
                'tools' => [['type' => 'file_search']],
            ]);

        if ($response->failed()) {
            $errorBody = $response->body();
            Log::error('Failed to create assistant', [
                'status' => $response->status(),
                'error' => $errorBody,
                'model' => $options['model'] ?? 'gpt-4o',
            ]);
            throw new \Exception('Failed to create assistant: ' . $errorBody);
        }

        $data = $response->json();
        $assistantId = $data['id'] ?? null;
        
        if (empty($assistantId)) {
            Log::error('Assistant created but no ID returned', ['response' => $data]);
            throw new \Exception('Failed to create assistant: No assistant ID returned');
        }
        
        return $assistantId;
    }

    /**
     * Create a thread
     */
    private function createThread(): string
    {
        $response = Http::timeout(30)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
                'OpenAI-Beta' => 'assistants=v2',
            ])
            ->post('https://api.openai.com/v1/threads');

        if ($response->failed()) {
            throw new \Exception('Failed to create thread: ' . $response->body());
        }

        $data = $response->json();
        return $data['id'];
    }

    /**
     * Add message to thread with file
     */
    private function addMessageToThread(string $threadId, string $text, string $fileId): void
    {
        $response = Http::timeout(30)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
                'OpenAI-Beta' => 'assistants=v2',
            ])
            ->post("https://api.openai.com/v1/threads/{$threadId}/messages", [
                'role' => 'user',
                'content' => $text,
                'attachments' => [
                    [
                        'file_id' => $fileId,
                        'tools' => [['type' => 'file_search']],
                    ],
                ],
            ]);

        if ($response->failed()) {
            $errorBody = $response->body();
            Log::error('Failed to add message to thread', [
                'thread_id' => $threadId,
                'file_id' => $fileId,
                'status' => $response->status(),
                'error' => $errorBody,
            ]);
            throw new \Exception('Failed to add message to thread: ' . $errorBody);
        }
    }

    /**
     * Run the assistant
     */
    private function runAssistant(string $threadId, string $assistantId): string
    {
        $response = Http::timeout(30)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
                'OpenAI-Beta' => 'assistants=v2',
            ])
            ->post("https://api.openai.com/v1/threads/{$threadId}/runs", [
                'assistant_id' => $assistantId,
            ]);

        if ($response->failed()) {
            throw new \Exception('Failed to run assistant: ' . $response->body());
        }

        $data = $response->json();
        return $data['id'];
    }

    /**
     * Wait for run to complete
     */
    private function waitForRunCompletion(string $threadId, string $runId, int $maxWait = 120): void
    {
        $startTime = time();
        $maxWaitTime = $startTime + $maxWait;

        while (time() < $maxWaitTime) {
            $status = $this->getRunStatus($threadId, $runId);
            
            if ($status === 'completed') {
                return;
            }
            
            if (in_array($status, ['failed', 'cancelled', 'expired'])) {
                throw new \Exception("Assistant run {$status}");
            }

            sleep(2);
        }

        throw new \Exception('Assistant run timeout');
    }

    /**
     * Get run status
     */
    private function getRunStatus(string $threadId, string $runId): string
    {
        $response = Http::timeout(30)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'OpenAI-Beta' => 'assistants=v2',
            ])
            ->get("https://api.openai.com/v1/threads/{$threadId}/runs/{$runId}");

        if ($response->failed()) {
            return 'error';
        }

        $data = $response->json();
        return $data['status'] ?? 'unknown';
    }

    /**
     * Get thread messages
     */
    private function getThreadMessages(string $threadId): string
    {
        $response = Http::timeout(30)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'OpenAI-Beta' => 'assistants=v2',
            ])
            ->get("https://api.openai.com/v1/threads/{$threadId}/messages");

        if ($response->failed()) {
            throw new \Exception('Failed to get thread messages: ' . $response->body());
        }

        $data = $response->json();
        $messages = $data['data'] ?? [];
        
        if (empty($messages)) {
            Log::error('No messages found in thread', ['thread_id' => $threadId]);
            throw new \Exception('No messages found in thread');
        }
        
        // Get the assistant's response (last message)
        foreach (array_reverse($messages) as $message) {
            if (($message['role'] ?? '') === 'assistant') {
                $content = $message['content'] ?? [];
                
                // Handle different content structures
                if (empty($content)) {
                    Log::warning('Assistant message has empty content', [
                        'thread_id' => $threadId,
                        'message_id' => $message['id'] ?? 'unknown'
                    ]);
                    continue;
                }
                
                // Content can be an array of content items
                foreach ($content as $contentItem) {
                    // Check if it's a text content type
                    if (($contentItem['type'] ?? '') === 'text') {
                        $textContent = $contentItem['text']['value'] ?? $contentItem['text']['content'] ?? '';
                        if (!empty($textContent)) {
                            return $textContent;
                        }
                    }
                }
                
                // Fallback: try to extract text directly from first content item
                if (isset($content[0])) {
                    $firstContent = $content[0];
                    // Try different possible structures
                    if (isset($firstContent['text']['value'])) {
                        return $firstContent['text']['value'];
                    }
                    if (isset($firstContent['text']['content'])) {
                        return $firstContent['text']['content'];
                    }
                    if (isset($firstContent['text'])) {
                        return is_string($firstContent['text']) 
                            ? $firstContent['text'] 
                            : ($firstContent['text']['value'] ?? $firstContent['text']['content'] ?? '');
                    }
                }
                
                Log::warning('Could not extract text from assistant message', [
                    'thread_id' => $threadId,
                    'message_id' => $message['id'] ?? 'unknown',
                    'content_structure' => json_encode($content)
                ]);
            }
        }

        Log::error('No assistant response found in thread', [
            'thread_id' => $threadId,
            'messages_count' => count($messages)
        ]);
        throw new \Exception('No assistant response found');
    }

    /**
     * Delete assistant
     */
    private function deleteAssistant(string $assistantId): void
    {
        Http::timeout(30)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'OpenAI-Beta' => 'assistants=v2',
            ])
            ->delete("https://api.openai.com/v1/assistants/{$assistantId}");
    }

    /**
     * Delete thread
     */
    private function deleteThread(string $threadId): void
    {
        Http::timeout(30)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'OpenAI-Beta' => 'assistants=v2',
            ])
            ->delete("https://api.openai.com/v1/threads/{$threadId}");
    }

    /**
     * Delete file from OpenAI
     */
    private function deleteFileFromOpenAI(string $fileId): void
    {
        try {
            Http::timeout(30)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                ])
                ->delete("https://api.openai.com/v1/files/{$fileId}");

        } catch (\Exception $e) {
            Log::warning('Failed to delete file from OpenAI', [
                'file_id' => $fileId,
                'error' => $e->getMessage(),
            ]);
            // Don't throw - this is cleanup, not critical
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

            // Increase text limit to capture more information (5000 characters)
            $limitedText = mb_substr($text, 0, 5000);
            if (strlen($text) > 5000) {
                $limitedText .= "\n\n[Note: CV content was truncated. Please extract all available information from the above text.]";
            }
            
            Log::info('Word File Text Extracted', [
                'original_length' => strlen($text),
                'preview' => substr($text, 0, 200) . '...',
            ]);
            
            // Send extracted text to OpenAI Chat Completions
            $messages = [
                [
                    'role' => 'system',
                    'content' => 'You are an expert CV/resume parser. Extract ALL available information from the CV text and return ONLY valid JSON. Do not include any explanations, markdown formatting, or code blocks - just return the raw JSON object.',
                ],
                [
                    'role' => 'user',
                    'content' => $prompt . "\n\n=== CV CONTENT ===\n" . $limitedText . "\n\n=== END CV CONTENT ===\n\nNow extract all information and return ONLY the JSON object:",
                ],
            ];

            // Use JSON mode for more reliable JSON output
            $result = $this->chatCompletion($messages, [
                'max_tokens' => 2000, // Increased to allow more detailed extraction
                'temperature' => 0.2, // Lower temperature for more consistent extraction
                'json_mode' => true, // Enable JSON mode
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

            // Increase text limit to capture more information (5000 characters)
            $limitedText = mb_substr($text, 0, 5000);
            if (strlen($text) > 5000) {
                $limitedText .= "\n\n[Note: CV content was truncated. Please extract all available information from the above text.]";
            }
            
            Log::info('Text File Content', [
                'original_length' => strlen($text),
                'preview' => substr($text, 0, 200) . '...',
            ]);
            
            // Send text to OpenAI Chat Completions
            $messages = [
                [
                    'role' => 'system',
                    'content' => 'You are an expert CV/resume parser. Extract ALL available information from the CV text and return ONLY valid JSON. Do not include any explanations, markdown formatting, or code blocks - just return the raw JSON object.',
                ],
                [
                    'role' => 'user',
                    'content' => $prompt . "\n\n=== CV CONTENT ===\n" . $limitedText . "\n\n=== END CV CONTENT ===\n\nNow extract all information and return ONLY the JSON object:",
                ],
            ];

            // Use JSON mode for more reliable JSON output
            $result = $this->chatCompletion($messages, [
                'max_tokens' => 2000, // Increased to allow more detailed extraction
                'temperature' => 0.2, // Lower temperature for more consistent extraction
                'json_mode' => true, // Enable JSON mode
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
        // OpenAI is instructed to return pure JSON, but can sometimes include
        // comments or markdown code fences. Be defensive and try multiple
        // strategies before failing.

        $attempts = [];

        // 1) Raw content first
        $attempts[] = $content;

        // 2) Strip common JS-style comments (e.g. "// Assuming ...")
        //    and block comments before decoding.
        $strippedComments = preg_replace('/\/\/.*$/m', '', $content);
        $strippedComments = preg_replace('/\/\*.*?\*\//s', '', $strippedComments);
        $attempts[] = $strippedComments;

        // 3) Extract JSON from ```json ... ``` or ``` ... ``` blocks
        if (preg_match('/```json\s*(.*?)\s*```/s', $content, $matches)) {
            $attempts[] = $matches[1];
        } elseif (preg_match('/```\s*(.*?)\s*```/s', $content, $matches)) {
            $attempts[] = $matches[1];
        }

        foreach ($attempts as $candidate) {
            if (!is_string($candidate) || trim($candidate) === '') {
                continue;
            }

            $json = json_decode($candidate, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
                return $json;
            }
        }

        Log::warning('Failed to parse OpenAI JSON response', [
            'content' => substr($content, 0, 500),
            'error' => json_last_error_msg(),
        ]);
        throw new \Exception('Invalid JSON response from OpenAI');
    }
}

