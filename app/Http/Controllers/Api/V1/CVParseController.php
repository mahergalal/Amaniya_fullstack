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
     *                     description="CV file (PDF)"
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
     *     )
     * )
     */
    public function parse(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'cv' => 'required|file|mimes:pdf|max:10240', // 10MB max
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed', $validator->errors(), 422);
        }

        try {
            $cvFile = $request->file('cv');
            $parsedData = $this->cvParseService->parseCV($cvFile);

            return $this->success($parsedData, 'CV parsed successfully');
        } catch (\Exception $e) {
            return $this->error('Failed to parse CV: ' . $e->getMessage(), [], 500);
        }
    }
}

