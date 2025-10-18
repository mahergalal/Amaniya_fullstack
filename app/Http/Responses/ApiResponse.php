<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Global API Response Class
 * 
 * Provides consistent response format across all API endpoints
 * following the specified schema structure.
 */
class ApiResponse
{
    /**
     * Create a successful response with data
     *
     * @param mixed $data
     * @param string|null $message
     * @param int $statusCode
     * @param array|null $pagination
     * @return JsonResponse
     */
    public static function success(
        mixed $data = null,
        ?string $message = null,
        int $statusCode = Response::HTTP_OK,
        ?array $pagination = null
    ): JsonResponse {
        $response = [
            'success' => true
        ];

        if ($data !== null) {
            $response['data'] = $data;
        }

        if ($message !== null) {
            $response['message'] = $message;
        }

        if ($pagination !== null) {
            $response['pagination'] = $pagination;
        }

        return response()->json($response, $statusCode);
    }

    /**
     * Create an error response
     *
     * @param array $errors
     * @param string|null $message
     * @param int $statusCode
     * @return JsonResponse
     */
    public static function error(
        array $errors,
        ?string $message = null,
        int $statusCode = Response::HTTP_BAD_REQUEST
    ): JsonResponse {
        $response = [
            'errors' => $errors
        ];

        if ($message !== null) {
            $response['message'] = $message;
        }

        return response()->json($response, $statusCode);
    }

    /**
     * Create a single error response
     *
     * @param string $message
     * @param string|null $code
     * @param string|null $details
     * @param int $statusCode
     * @return JsonResponse
     */
    public static function singleError(
        string $message,
        ?string $code = null,
        ?string $details = null,
        int $statusCode = Response::HTTP_BAD_REQUEST
    ): JsonResponse {
        $error = ['message' => $message];

        if ($code !== null) {
            $error['code'] = $code;
        }

        if ($details !== null) {
            $error['details'] = $details;
        }

        return self::error([$error], null, $statusCode);
    }

    /**
     * Create a validation error response
     *
     * @param array $validationErrors
     * @param string|null $message
     * @return JsonResponse
     */
    public static function validationError(
        array $validationErrors,
        ?string $message = 'Validation failed'
    ): JsonResponse {
        $errors = [];

        foreach ($validationErrors as $field => $fieldErrors) {
            foreach ((array) $fieldErrors as $error) {
                $errors[] = [
                    'message' => $error,
                    'code' => 'VALIDATION_ERROR',
                    'details' => "Field: {$field}"
                ];
            }
        }

        return self::error($errors, $message, Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    /**
     * Create a not found response
     *
     * @param string $resource
     * @return JsonResponse
     */
    public static function notFound(string $resource = 'Resource'): JsonResponse
    {
        return self::singleError(
            "{$resource} not found",
            'NOT_FOUND',
            null,
            Response::HTTP_NOT_FOUND
        );
    }

    /**
     * Create an unauthorized response
     *
     * @param string $message
     * @return JsonResponse
     */
    public static function unauthorized(string $message = 'Unauthorized'): JsonResponse
    {
        return self::singleError(
            $message,
            'UNAUTHORIZED',
            null,
            Response::HTTP_UNAUTHORIZED
        );
    }

    /**
     * Create a forbidden response
     *
     * @param string $message
     * @return JsonResponse
     */
    public static function forbidden(string $message = 'Forbidden'): JsonResponse
    {
        return self::singleError(
            $message,
            'FORBIDDEN',
            null,
            Response::HTTP_FORBIDDEN
        );
    }

    /**
     * Create a server error response
     *
     * @param string $message
     * @param string|null $details
     * @return JsonResponse
     */
    public static function serverError(
        string $message = 'Internal server error',
        ?string $details = null
    ): JsonResponse {
        return self::singleError(
            $message,
            'SERVER_ERROR',
            $details,
            Response::HTTP_INTERNAL_SERVER_ERROR
        );
    }

    /**
     * Create a paginated response
     *
     * @param LengthAwarePaginator $paginator
     * @param mixed $data
     * @param string|null $message
     * @return JsonResponse
     */
    public static function paginated(
        LengthAwarePaginator $paginator,
        mixed $data = null,
        ?string $message = null
    ): JsonResponse {
        $pagination = [
            'total' => $paginator->total(),
            'per_page' => $paginator->perPage(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
            'has_more_pages' => $paginator->hasMorePages(),
            'cursor' => $paginator->hasMorePages() ? $paginator->nextPageUrl() : null
        ];

        $responseData = $data ?? $paginator->items();

        return self::success($responseData, $message, Response::HTTP_OK, $pagination);
    }

    /**
     * Create a collection response with pagination metadata
     *
     * @param Collection $collection
     * @param string|null $message
     * @param int $total
     * @param string|null $cursor
     * @return JsonResponse
     */
    public static function collection(
        Collection $collection,
        ?string $message = null,
        int $total = null,
        ?string $cursor = null
    ): JsonResponse {
        $pagination = null;

        if ($total !== null || $cursor !== null) {
            $pagination = [];
            
            if ($total !== null) {
                $pagination['total'] = $total;
            }
            
            if ($cursor !== null) {
                $pagination['cursor'] = $cursor;
            }
        }

        return self::success($collection, $message, Response::HTTP_OK, $pagination);
    }

    /**
     * Create a created response
     *
     * @param mixed $data
     * @param string|null $message
     * @return JsonResponse
     */
    public static function created(mixed $data = null, ?string $message = 'Resource created successfully'): JsonResponse
    {
        return self::success($data, $message, Response::HTTP_CREATED);
    }

    /**
     * Create a no content response
     *
     * @param string|null $message
     * @return JsonResponse
     */
    public static function noContent(?string $message = 'Operation completed successfully'): JsonResponse
    {
        return self::success(null, $message, Response::HTTP_NO_CONTENT);
    }
}
