<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Services\VoiceService;
use App\Http\Controllers\Api\V1\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class VoiceController extends BaseController
{
    public function __construct(
        private readonly VoiceService $voiceService
    ) {}

    /**
     * Convert speech to text
     * 
     * @OA\Post(
     *     path="/api/v1/speech-to-text",
     *     tags={"Voice"},
     *     summary="Convert speech to text",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(
     *                     property="audio",
     *                     type="string",
     *                     format="binary",
     *                     description="Audio file (webm, mp3, wav)"
     *                 ),
     *                 @OA\Property(
     *                     property="language",
     *                     type="string",
     *                     default="auto",
     *                     description="Language code: 'ar' for Arabic, 'en' for English, 'auto' for auto-detection (default)"
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Transcription successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean"),
     *             @OA\Property(property="data", type="object"),
     *             @OA\Property(property="message", type="string")
     *         )
     *     )
     * )
     */
    public function speechToText(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'audio' => 'required|file|mimes:webm,mp3,wav,m4a,ogg,mp4|max:10240',
            'language' => 'sometimes|string|in:ar,en,auto',
        ]);

        if ($validator->fails()) {
            // Convert MessageBag to array for standardized API response
            return $this->validationError($validator->errors()->toArray(), 'Validation failed');
        }

        try {
            $audioFile = $request->file('audio');
            $language = $request->input('language', 'auto');

            $result = $this->voiceService->speechToText($audioFile, $language);

            return $this->success($result, 'Speech transcribed successfully');
        } catch (\Exception $e) {
            // Handle OpenAI quota/billing errors more gracefully
            $message = $e->getMessage();
            if (str_contains($message, 'insufficient_quota') || str_contains($message, 'quota')) {
                return $this->singleError(
                    'Speech-to-text service has reached its usage limit. Please check your OpenAI plan/billing or try again later.',
                    'speech_to_text_quota_exceeded',
                    $message,
                    429
                );
            }

            return $this->serverError(
                'Failed to transcribe speech. Please try again later.',
                $message
            );
        }
    }
}

