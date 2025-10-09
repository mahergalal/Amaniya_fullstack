<?php

namespace App\Http\Traits;

use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * HasApiResponse Trait
 * 
 * Provides convenient methods for controllers to use the global API response format.
 */
trait HasApiResponse
{
    /**
     * Return a successful response with data
     *
     * @param mixed $data
     * @param string|null $message
     * @param int $statusCode
     * @param array|null $pagination
     * @return JsonResponse
     */
    protected function success(
        mixed $data = null,
        ?string $message = null,
        int $statusCode = Response::HTTP_OK,
        ?array $pagination = null
    ): JsonResponse {
        return ApiResponse::success($data, $message, $statusCode, $pagination);
    }

    /**
     * Return an error response
     *
     * @param array $errors
     * @param string|null $message
     * @param int $statusCode
     * @return JsonResponse
     */
    protected function error(
        array $errors,
        ?string $message = null,
        int $statusCode = Response::HTTP_BAD_REQUEST
    ): JsonResponse {
        return ApiResponse::error($errors, $message, $statusCode);
    }

    /**
     * Return a single error response
     *
     * @param string $message
     * @param string|null $code
     * @param string|null $details
     * @param int $statusCode
     * @return JsonResponse
     */
    protected function singleError(
        string $message,
        ?string $code = null,
        ?string $details = null,
        int $statusCode = Response::HTTP_BAD_REQUEST
    ): JsonResponse {
        return ApiResponse::singleError($message, $code, $details, $statusCode);
    }

    /**
     * Return a validation error response
     *
     * @param array $validationErrors
     * @param string|null $message
     * @return JsonResponse
     */
    protected function validationError(
        array $validationErrors,
        ?string $message = 'Validation failed'
    ): JsonResponse {
        return ApiResponse::validationError($validationErrors, $message);
    }

    /**
     * Return a not found response
     *
     * @param string $resource
     * @return JsonResponse
     */
    protected function notFound(string $resource = 'Resource'): JsonResponse
    {
        return ApiResponse::notFound($resource);
    }

    /**
     * Return an unauthorized response
     *
     * @param string $message
     * @return JsonResponse
     */
    protected function unauthorized(string $message = 'Unauthorized'): JsonResponse
    {
        return ApiResponse::unauthorized($message);
    }

    /**
     * Return a forbidden response
     *
     * @param string $message
     * @return JsonResponse
     */
    protected function forbidden(string $message = 'Forbidden'): JsonResponse
    {
        return ApiResponse::forbidden($message);
    }

    /**
     * Return a server error response
     *
     * @param string $message
     * @param string|null $details
     * @return JsonResponse
     */
    protected function serverError(
        string $message = 'Internal server error',
        ?string $details = null
    ): JsonResponse {
        return ApiResponse::serverError($message, $details);
    }

    /**
     * Return a created response
     *
     * @param mixed $data
     * @param string|null $message
     * @return JsonResponse
     */
    protected function created(mixed $data = null, ?string $message = 'Resource created successfully'): JsonResponse
    {
        return ApiResponse::created($data, $message);
    }

    /**
     * Return a no content response
     *
     * @param string|null $message
     * @return JsonResponse
     */
    protected function noContent(?string $message = 'Operation completed successfully'): JsonResponse
    {
        return ApiResponse::noContent($message);
    }
}
