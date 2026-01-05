<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Services\ChatbotService;
use App\Application\Services\CVGenerationService;
use App\Application\Services\WorkerProfileService;
use App\Http\Controllers\Api\V1\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class ChatbotController extends BaseController
{
    public function __construct(
        private readonly ChatbotService $chatbotService,
        private readonly CVGenerationService $cvGenerationService,
        private readonly WorkerProfileService $workerProfileService
    ) {}

    /**
     * Start a new chatbot session
     * 
     * @OA\Post(
     *     path="/api/v1/chatbot/start",
     *     tags={"Chatbot"},
     *     summary="Start chatbot session",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Session started successfully"
     *     )
     * )
     */
    public function start(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $language = $request->input('language', 'en'); // Default to English
            
            // Check if user has an active session
            $activeSession = $this->chatbotService->getActiveSession($user->id);
            
            if ($activeSession) {
                return $this->success([
                    'session_id' => $activeSession->session_id,
                    'messages' => $activeSession->messages,
                    'collected_data' => $activeSession->collected_data,
                ], 'Active session found');
            }

            // Create new session with language
            $session = $this->chatbotService->startSession($user->id, $language);

            return $this->success([
                'session_id' => $session->session_id,
                'messages' => $session->messages,
                'collected_data' => $session->collected_data,
            ], 'Chatbot session started successfully');
        } catch (\Exception $e) {
            return $this->error('Failed to start chatbot session: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * Send message to chatbot
     * 
     * @OA\Post(
     *     path="/api/v1/chatbot/message",
     *     tags={"Chatbot"},
     *     summary="Send message to chatbot",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="session_id", type="string"),
     *             @OA\Property(property="message", type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Message processed successfully"
     *     )
     * )
     */
    public function message(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|string',
            'message' => 'required|string|max:1000',
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed', $validator->errors(), 422);
        }

        try {
            $sessionId = $request->input('session_id');
            $userMessage = $request->input('message');
            $language = $request->input('language', 'en'); // Default to English

            // Verify session belongs to user
            $session = $this->chatbotService->getSession($sessionId);
            if (!$session || $session->user_id !== $request->user()->id) {
                return $this->error('Session not found or access denied', [], 404);
            }

            $response = $this->chatbotService->processMessage($sessionId, $userMessage, $language);

            // Get updated session
            $updatedSession = $this->chatbotService->getSession($sessionId);
            
            if (!$updatedSession) {
                return $this->error('Session not found after processing', [], 404);
            }

            return $this->success([
                'message' => $response['message'],
                'completed' => $response['completed'] ?? false,
                'collected_data' => $updatedSession->collected_data ?? [],
                'messages' => $updatedSession->messages ?? [],
            ], 'Message processed successfully');
        } catch (\Exception $e) {
            \Log::error('Chatbot Message Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'session_id' => $request->input('session_id'),
            ]);
            return $this->error('Failed to process message: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * Get session details
     */
    public function getSession(Request $request, string $sessionId): JsonResponse
    {
        try {
            $session = $this->chatbotService->getSession($sessionId);
            
            if (!$session || $session->user_id !== $request->user()->id) {
                return $this->error('Session not found or access denied', [], 404);
            }

            return $this->success([
                'session_id' => $session->session_id,
                'status' => $session->status,
                'messages' => $session->messages,
                'collected_data' => $session->collected_data,
                'created_at' => $session->created_at,
                'completed_at' => $session->completed_at,
            ], 'Session retrieved successfully');
        } catch (\Exception $e) {
            return $this->error('Failed to get session: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * Complete session and get collected data
     */
    public function complete(Request $request, string $sessionId): JsonResponse
    {
        try {
            $session = $this->chatbotService->getSession($sessionId);
            
            if (!$session || $session->user_id !== $request->user()->id) {
                return $this->error('Session not found or access denied', [], 404);
            }

            $collectedData = $this->chatbotService->completeSession($sessionId);

            return $this->success([
                'collected_data' => $collectedData,
                'session_id' => $sessionId,
            ], 'Session completed successfully');
        } catch (\Exception $e) {
            return $this->error('Failed to complete session: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * Delete/abandon session
     */
    public function delete(Request $request, string $sessionId): JsonResponse
    {
        try {
            $session = $this->chatbotService->getSession($sessionId);
            
            if (!$session || $session->user_id !== $request->user()->id) {
                return $this->error('Session not found or access denied', [], 404);
            }

            $session->update(['status' => 'abandoned']);
            $session->delete();

            return $this->success([], 'Session deleted successfully');
        } catch (\Exception $e) {
            return $this->error('Failed to delete session: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * Generate PDF CV from chatbot collected data
     * 
     * @OA\Post(
     *     path="/api/v1/chatbot/generate-cv",
     *     tags={"Chatbot"},
     *     summary="Generate PDF CV from chatbot data",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="session_id", type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="CV generated successfully"
     *     )
     * )
     */
    public function generatePdfCv(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed', $validator->errors(), 422);
        }

        try {
            $sessionId = $request->input('session_id');
            $language = $request->input('language', 'en'); // Default to English
            $user = $request->user();

            // Verify session belongs to user
            $session = $this->chatbotService->getSession($sessionId);
            if (!$session || $session->user_id !== $user->id) {
                return $this->error('Session not found or access denied', [], 404);
            }

            // Get collected data
            $collectedData = $session->collected_data ?? [];

            if (empty($collectedData)) {
                return $this->error('No data collected yet. Please complete the chatbot conversation first.', [], 400);
            }

            // Generate PDF with language
            $pdfPath = $this->cvGenerationService->generatePDF($collectedData, $user->id, $language);

            // Save CV to worker profile (same as manual upload)
            $profile = $user->workerProfile;
            if ($profile) {
                // Delete old CV if exists
                if ($profile->cv_path) {
                    Storage::disk('public')->delete($profile->cv_path);
                }
                
                // Update profile with new CV path
                $profile->update(['cv_path' => $pdfPath]);
            }

            // Get PDF URL
            $pdfUrl = Storage::disk('public')->url($pdfPath);

            // URL encode the base64 encoded path to ensure it's safe for URL
            $encodedPath = base64_encode($pdfPath);
            $downloadUrl = url('/api/v1/chatbot/download-cv/' . urlencode($encodedPath));

            return $this->success([
                'cv_path' => $pdfPath,
                'cv_url' => $pdfUrl,
                'download_url' => $downloadUrl,
            ], 'CV generated and saved successfully');
        } catch (\Exception $e) {
            \Log::error('CV Generation Error', [
                'session_id' => $request->input('session_id'),
                'user_id' => $request->user()->id ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return $this->error('Failed to generate CV: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * Download generated CV
     */
    public function downloadCv(Request $request, string $path): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        try {
            // The path parameter might be URL encoded by Laravel router, so decode it first
            $decodedPathFromUrl = urldecode($path);
            
            // Then base64 decode
            $decodedPath = base64_decode($decodedPathFromUrl, true);
            
            if ($decodedPath === false) {
                \Log::error('CV Download Error: Invalid base64 path', [
                    'raw_path' => $path,
                    'url_decoded_path' => $decodedPathFromUrl,
                    'user_id' => $request->user()->id ?? null,
                ]);
                abort(400, 'Invalid CV path');
            }
            
            if (empty($decodedPath)) {
                \Log::error('CV Download Error: Empty decoded path', [
                    'raw_path' => $path,
                    'url_decoded_path' => $decodedPathFromUrl,
                    'user_id' => $request->user()->id ?? null,
                ]);
                abort(400, 'CV path is empty');
            }
            
            if (!Storage::disk('public')->exists($decodedPath)) {
                \Log::error('CV Download Error: File not found in storage', [
                    'decoded_path' => $decodedPath,
                    'raw_path' => $path,
                    'url_decoded_path' => $decodedPathFromUrl,
                    'storage_disk' => 'public',
                    'user_id' => $request->user()->id ?? null,
                ]);
                abort(404, 'CV file not found');
            }

            $filePath = Storage::disk('public')->path($decodedPath);
            
            if (!file_exists($filePath)) {
                \Log::error('CV Download Error: Physical file does not exist', [
                    'file_path' => $filePath,
                    'decoded_path' => $decodedPath,
                    'storage_path' => Storage::disk('public')->path(''),
                    'user_id' => $request->user()->id ?? null,
                ]);
                abort(404, 'CV file not found on disk');
            }
            
            if (!is_readable($filePath)) {
                \Log::error('CV Download Error: File is not readable', [
                    'file_path' => $filePath,
                    'file_permissions' => substr(sprintf('%o', fileperms($filePath)), -4),
                    'user_id' => $request->user()->id ?? null,
                ]);
                abort(403, 'CV file is not accessible');
            }
            
            return response()->download($filePath, basename($decodedPath), [
                'Content-Type' => 'application/pdf',
            ]);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            // Re-throw HTTP exceptions (abort calls)
            throw $e;
        } catch (\Exception $e) {
            \Log::error('CV Download Error: Exception occurred', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'raw_path' => $path ?? 'N/A',
                'user_id' => $request->user()->id ?? null,
            ]);
            abort(500, 'Failed to download CV: ' . $e->getMessage());
        }
    }
}

