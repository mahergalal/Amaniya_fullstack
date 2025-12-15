<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Services\CVParseService;
use App\Http\Controllers\Api\V1\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CVParseController extends BaseController
{
    public function __construct(
        private readonly CVParseService $cvParseService
    ) {}

    /**
     * Parse CV file and extract structured data
     * Supports PDF, Word (DOC/DOCX), and text files
     * 
     * @OA\Post(
     *     path="/api/v1/cv/parse",
     *     tags={"CV"},
     *     summary="Parse CV and extract data",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(
     *                     property="cv",
     *                     type="string",
     *                     format="binary",
     *                     description="CV file (PDF, DOC, DOCX, or TXT)"
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="CV parsed successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean"),
     *             @OA\Property(property="data", type="object"),
     *             @OA\Property(property="message", type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=429,
     *         description="OpenAI quota exceeded",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string")
     *         )
     *     )
     * )
     */
    public function parse(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'cv' => 'required|file|mimes:pdf,doc,docx,txt,rtf|max:10240', // 10MB max, supports multiple formats
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors(), 'Validation failed. Please upload a PDF, Word document, or text file (max 10MB).');
        }

        try {
            $cvFile = $request->file('cv');
            $parsedData = $this->cvParseService->parseCV($cvFile);

            return $this->success($parsedData, 'CV parsed successfully');
        } catch (\Exception $e) {
            $message = $e->getMessage();
            
            // Handle OpenAI quota errors specifically
            if (str_contains($message, 'insufficient_quota') || 
                str_contains($message, 'quota') || 
                str_contains($message, 'quota exceeded')) {
                return $this->singleError(
                    'OpenAI API quota exceeded. Please check your OpenAI billing or try again later.',
                    'openai_quota_exceeded',
                    $message,
                    429
                );
            }
            
            // Handle unsupported file type errors
            if (str_contains($message, 'Unsupported file type')) {
                return $this->validationError(
                    ['cv' => [$message]],
                    'Unsupported file type'
                );
            }
            
            // Generic server error
            return $this->serverError(
                'Failed to parse CV. Please ensure the file is readable and try again.',
                $message
            );
        }
    }
}

