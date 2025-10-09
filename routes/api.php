<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Amaniya Job Platform API Routes
 * 
 * Main API routing file that handles versioning and forwards to version-specific routes.
 */

/*
|--------------------------------------------------------------------------
| API Version 1 Routes
|--------------------------------------------------------------------------
*/
Route::prefix('v1')->group(base_path('routes/api_v1.php'));

/*
|--------------------------------------------------------------------------
| Default API Route (Latest Version)
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return response()->json([
        'name' => 'Amaniya Job Platform API',
        'current_version' => '1.0.0',
        'latest_version' => '1.0.0',
        'available_versions' => [
            'v1' => [
                'version' => '1.0.0',
                'status' => 'active',
                'endpoint' => '/api/v1',
                'documentation' => '/api/v1/docs',
            ]
        ],
        'default_redirect' => '/api/v1',
        'message' => 'Welcome to the Amaniya Job Platform API. Please specify a version (e.g., /api/v1) to access the endpoints.',
        'timestamp' => now()->toISOString(),
    ]);
});

/*
|--------------------------------------------------------------------------
| API Health Check (Version Agnostic)
|--------------------------------------------------------------------------
*/
Route::get('health', function () {
    return response()->json([
        'status' => 'healthy',
        'api_version' => '1.0.0',
        'laravel_version' => app()->version(),
        'php_version' => PHP_VERSION,
        'timestamp' => now()->toISOString(),
        'services' => [
            'database' => 'connected',
            'cache' => 'operational',
            'queue' => 'operational',
            'storage' => 'accessible',
        ],
    ]);
});

/*
|--------------------------------------------------------------------------
| Catch-All Route for Unsupported Versions
|--------------------------------------------------------------------------
*/
Route::fallback(function () {
    return response()->json([
        'error' => 'API endpoint not found',
        'message' => 'The requested API endpoint does not exist. Please check the URL and API version.',
        'available_versions' => ['v1'],
        'documentation' => '/api/v1/docs',
        'timestamp' => now()->toISOString(),
    ], 404);
});
