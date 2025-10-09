<?php

namespace App\Http\Resources;

/**
 * @OA\Components(
 *     @OA\Schema(
 *         schema="response.APIResponse",
 *         type="object",
 *         description="Standard API response format",
 *         @OA\Property(
 *             property="data",
 *             type="object",
 *             description="Response data",
 *             nullable=true
 *         ),
 *         @OA\Property(
 *             property="message",
 *             type="string",
 *             description="Response message",
 *             example="Operation completed successfully",
 *             nullable=true
 *         ),
 *         @OA\Property(
 *             property="errors",
 *             type="array",
 *             description="Array of error objects",
 *             @OA\Items(ref="#/components/schemas/response.Error"),
 *             nullable=true
 *         ),
 *         @OA\Property(
 *             property="pagination",
 *             ref="#/components/schemas/response.PaginationMetadata",
 *             nullable=true
 *         )
 *     ),
 *     @OA\Schema(
 *         schema="response.Error",
 *         type="object",
 *         description="Error object structure",
 *         @OA\Property(
 *             property="message",
 *             type="string",
 *             description="Error message",
 *             example="Validation failed"
 *         ),
 *         @OA\Property(
 *             property="code",
 *             type="string",
 *             description="Error code",
 *             example="VALIDATION_ERROR",
 *             nullable=true
 *         ),
 *         @OA\Property(
 *             property="details",
 *             type="string",
 *             description="Additional error details",
 *             example="Field: email",
 *             nullable=true
 *         )
 *     ),
 *     @OA\Schema(
 *         schema="response.PaginationMetadata",
 *         type="object",
 *         description="Pagination metadata",
 *         @OA\Property(
 *             property="total",
 *             type="integer",
 *             description="Total number of items",
 *             example=150
 *         ),
 *         @OA\Property(
 *             property="cursor",
 *             type="string",
 *             description="Next page cursor or URL",
 *             example="https://api.example.com/v1/jobs?page=2",
 *             nullable=true
 *         )
 *     ),
 *     @OA\Schema(
 *         schema="response.Success",
 *         type="object",
 *         description="Successful operation response",
 *         @OA\Property(
 *             property="data",
 *             type="object",
 *             description="Response data"
 *         ),
 *         @OA\Property(
 *             property="message",
 *             type="string",
 *             description="Success message",
 *             example="Operation completed successfully"
 *         )
 *     ),
 *     @OA\Schema(
 *         schema="response.Created",
 *         type="object",
 *         description="Resource created response",
 *         @OA\Property(
 *             property="data",
 *             type="object",
 *             description="Created resource data"
 *         ),
 *         @OA\Property(
 *             property="message",
 *             type="string",
 *             description="Creation success message",
 *             example="Resource created successfully"
 *         )
 *     ),
 *     @OA\Schema(
 *         schema="response.ErrorResponse",
 *         type="object",
 *         description="Error response",
 *         @OA\Property(
 *             property="errors",
 *             type="array",
 *             description="Array of error objects",
 *             @OA\Items(ref="#/components/schemas/response.Error")
 *         ),
 *         @OA\Property(
 *             property="message",
 *             type="string",
 *             description="Error message",
 *             example="Validation failed",
 *             nullable=true
 *         )
 *     ),
 *     @OA\Schema(
 *         schema="response.Paginated",
 *         type="object",
 *         description="Paginated response",
 *         @OA\Property(
 *             property="data",
 *             type="array",
 *             description="Array of items",
 *             @OA\Items(type="object")
 *         ),
 *         @OA\Property(
 *             property="message",
 *             type="string",
 *             description="Response message",
 *             example="Items retrieved successfully"
 *         ),
 *         @OA\Property(
 *             property="pagination",
 *             ref="#/components/schemas/response.PaginationMetadata"
 *         )
 *     ),
 *     @OA\Schema(
 *         schema="response.ValidationError",
 *         type="object",
 *         description="Validation error response",
 *         @OA\Property(
 *             property="errors",
 *             type="array",
 *             description="Array of validation errors",
 *             @OA\Items(
 *                 type="object",
 *                 @OA\Property(
 *                     property="message",
 *                     type="string",
 *                     example="The email field is required."
 *                 ),
 *                 @OA\Property(
 *                     property="code",
 *                     type="string",
 *                     example="VALIDATION_ERROR"
 *                 ),
 *                 @OA\Property(
 *                     property="details",
 *                     type="string",
 *                     example="Field: email"
 *                 )
 *             )
 *         ),
 *         @OA\Property(
 *             property="message",
 *             type="string",
 *             description="Validation error message",
 *             example="Validation failed"
 *         )
 *     ),
 *     @OA\Schema(
 *         schema="response.NotFound",
 *         type="object",
 *         description="Resource not found error",
 *         @OA\Property(
 *             property="errors",
 *             type="array",
 *             @OA\Items(
 *                 type="object",
 *                 @OA\Property(
 *                     property="message",
 *                     type="string",
 *                     example="Resource not found"
 *                 ),
 *                 @OA\Property(
 *                     property="code",
 *                     type="string",
 *                     example="NOT_FOUND"
 *                 )
 *             )
 *         )
 *     ),
 *     @OA\Schema(
 *         schema="response.Unauthorized",
 *         type="object",
 *         description="Unauthorized access error",
 *         @OA\Property(
 *             property="errors",
 *             type="array",
 *             @OA\Items(
 *                 type="object",
 *                 @OA\Property(
 *                     property="message",
 *                     type="string",
 *                     example="Unauthorized"
 *                 ),
 *                 @OA\Property(
 *                     property="code",
 *                     type="string",
 *                     example="UNAUTHORIZED"
 *                 )
 *             )
 *         )
 *     ),
 *     @OA\Schema(
 *         schema="response.Forbidden",
 *         type="object",
 *         description="Forbidden access error",
 *         @OA\Property(
 *             property="errors",
 *             type="array",
 *             @OA\Items(
 *                 type="object",
 *                 @OA\Property(
 *                     property="message",
 *                     type="string",
 *                     example="Forbidden"
 *                 ),
 *                 @OA\Property(
 *                     property="code",
 *                     type="string",
 *                     example="FORBIDDEN"
 *                 )
 *             )
 *         )
 *     ),
 *     @OA\Schema(
 *         schema="response.ServerError",
 *         type="object",
 *         description="Internal server error",
 *         @OA\Property(
 *             property="errors",
 *             type="array",
 *             @OA\Items(
 *                 type="object",
 *                 @OA\Property(
 *                     property="message",
 *                     type="string",
 *                     example="Internal server error"
 *                 ),
 *                 @OA\Property(
 *                     property="code",
 *                     type="string",
 *                     example="SERVER_ERROR"
 *                 ),
 *                 @OA\Property(
 *                     property="details",
 *                     type="string",
 *                     example="Database connection failed",
 *                     nullable=true
 *                 )
 *             )
 *         )
 *     )
 * )
 * 
 * Swagger Schema Definitions for API Responses
 * 
 * This file contains the OpenAPI schema definitions for consistent API responses.
 * These schemas should be referenced in controller annotations.
 */
class SwaggerSchemas
{
    /**
     * Global API Response Schema
     * 
     * This method is kept for reference but the schema is defined at the class level.
     */
    public function apiResponse() {}

    /**
     * Error Schema
     * 
     * This method is kept for reference but the schema is defined at the class level.
     */
    public function error() {}

    /**
     * Pagination Metadata Schema
     * 
     * This method is kept for reference but the schema is defined at the class level.
     */
    public function paginationMetadata() {}

    /**
     * Success Response Schema
     * 
     * This method is kept for reference but the schema is defined at the class level.
     */
    public function success() {}

    /**
     * Created Response Schema
     * 
     * This method is kept for reference but the schema is defined at the class level.
     */
    public function created() {}

    /**
     * Error Response Schema
     * 
     * This method is kept for reference but the schema is defined at the class level.
     */
    public function errorResponse() {}

    /**
     * Paginated Response Schema
     * 
     * This method is kept for reference but the schema is defined at the class level.
     */
    public function paginated() {}

    /**
     * Validation Error Schema
     * 
     * This method is kept for reference but the schema is defined at the class level.
     */
    public function validationError() {}

    /**
     * Not Found Error Schema
     * 
     * This method is kept for reference but the schema is defined at the class level.
     */
    public function notFound() {}

    /**
     * Unauthorized Error Schema
     * 
     * This method is kept for reference but the schema is defined at the class level.
     */
    public function unauthorized() {}

    /**
     * Forbidden Error Schema
     * 
     * This method is kept for reference but the schema is defined at the class level.
     */
    public function forbidden() {}

    /**
     * Server Error Schema
     * 
     * This method is kept for reference but the schema is defined at the class level.
     */
    public function serverError() {}
}
