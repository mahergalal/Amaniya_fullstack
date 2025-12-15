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
     *                     default="ar",
     *                     description="Language code (ar, en)"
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
            'audio' => 'required|file|mimes:webm,mp3,wav,m4a|max:10240', // 10MB max
            'language' => 'sometimes|string|in:ar,en',
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed', $validator->errors(), 422);
        }

        try {
            $audioFile = $request->file('audio');
            $language = $request->input('language', 'ar');

            $result = $this->voiceService->speechToText($audioFile, $language);

            return $this->success($result, 'Speech transcribed successfully');
        } catch (\Exception $e) {
            return $this->error('Failed to transcribe speech: ' . $e->getMessage(), [], 500);
        }
    }
}

