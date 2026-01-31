<?php

use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Sitemap for search engines (Google, etc.) – must be before catch-all
Route::get('sitemap.xml', SitemapController::class)->name('sitemap');

// Favicon: serve golden logo (matches header) so Google/search show same branding
Route::get('favicon.ico', function () {
    $path = public_path('favicon-golden.png');
    if (!file_exists($path)) {
        abort(404);
    }
    return response()->file($path, ['Content-Type' => 'image/png']);
})->name('favicon');

// Default Laravel Welcome Check
// Route::get('/', function () {
//     return view('welcome');
// });

// Angular SPA Catch-All Route (Enable this after copying Angular build to public folder)
Route::any('/{any}', function () {
    return file_get_contents(public_path('index.html'));
})->where('any', '^(?!api|storage|sitemap\.xml|favicon\.ico).*$'); // Exclude /api, /storage, sitemap, favicon

Route::get('/', function () {
    return file_get_contents(public_path('index.html'));
});

// Simple login route to prevent authentication errors
Route::get('/login', function () {
    return response()->json(['message' => 'Please use API authentication'], 401);
})->name('login');

// Test route for Google OAuth (for testing purposes)
Route::get('/test-google-oauth', function () {
    $workerUrl = url('/api/v1/auth/google?role=worker');
    $companyUrl = url('/api/v1/auth/google?role=company_admin');
    
    return "
    <html>
    <head>
        <title>Google OAuth Test</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 20px; }
            .button { 
                display: inline-block; 
                padding: 10px 20px; 
                margin: 10px; 
                background-color: #4285f4; 
                color: white; 
                text-decoration: none; 
                border-radius: 5px; 
            }
            .button:hover { background-color: #3367d6; }
            .info { background-color: #f0f8ff; padding: 15px; border-radius: 5px; margin: 20px 0; }
        </style>
    </head>
    <body>
        <h1>Google OAuth Test Page</h1>
        
        <div class='info'>
            <h3>Test Google OAuth Integration</h3>
            <p>Click the buttons below to test the Google OAuth flow:</p>
        </div>
        
        <h3>Register/Login with Google:</h3>
        <a href='{$workerUrl}' class='button'>Register as Worker</a>
        <a href='{$companyUrl}' class='button'>Register as Company Admin</a>
        
        <div class='info'>
            <h3>Expected Behavior:</h3>
            <ul>
                <li>Clicking a button will redirect you to Google's OAuth consent screen</li>
                <li>After granting permission, you'll be redirected back to the callback URL</li>
                <li>The callback will create/login the user and return a JSON response with JWT token</li>
            </ul>
        </div>
        
        <div class='info'>
            <h3>Environment Setup Required:</h3>
            <p>Make sure you have set these environment variables:</p>
            <ul>
                <li><code>GOOGLE_CLIENT_ID</code> - Your Google OAuth Client ID</li>
                <li><code>GOOGLE_CLIENT_SECRET</code> - Your Google OAuth Client Secret</li>
                <li><code>GOOGLE_REDIRECT_URI</code> - Should be: <code>http://localhost:8000/api/v1/auth/google/callback</code></li>
            </ul>
        </div>
    </body>
    </html>
    ";
});