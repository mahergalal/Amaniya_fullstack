<?php
/**
 * Quick diagnostic script to check image URLs returned by the API
 * 
 * Usage: php check-image-urls.php
 * 
 * This script checks:
 * 1. APP_URL configuration
 * 2. Example asset() URLs generated
 * 3. What the API would return for logos and profile photos
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "========================================\n";
echo "Image URL Diagnostic Tool\n";
echo "========================================\n\n";

// 1. Check APP_URL
echo "1. Checking APP_URL configuration...\n";
$appUrl = config('app.url');
echo "   APP_URL: {$appUrl}\n";

if (empty($appUrl) || $appUrl === 'http://localhost') {
    echo "   ⚠️  WARNING: APP_URL is not set correctly for production!\n";
    echo "   Should be: https://amaniyajobs.com (main domain, not API subdomain)\n";
} else {
    // Check if it's using API subdomain
    if (strpos($appUrl, 'api.') !== false) {
        echo "   ⚠️  WARNING: APP_URL uses API subdomain, but storage files are served from main domain!\n";
        echo "   Current: {$appUrl}\n";
        echo "   Should be: " . str_replace('api.', '', $appUrl) . "\n";
        echo "   This will cause incorrect URLs in API responses.\n";
    } else {
        echo "   ✓ APP_URL looks correct\n";
    }
}

// 2. Test asset() helper
echo "\n2. Testing asset() helper...\n";
$testLogoPath = 'logos/test-logo.jpg';
$testPhotoPath = 'profile-photos/test-photo.jpg';

$logoUrl = asset('storage/' . $testLogoPath);
$photoUrl = asset('storage/' . $testPhotoPath);

echo "   Logo URL example: {$logoUrl}\n";
echo "   Photo URL example: {$photoUrl}\n";

// Check if URLs point to correct domain
$expectedDomain = 'amaniyajobs.com';
$logoDomain = parse_url($logoUrl, PHP_URL_HOST);
$photoDomain = parse_url($photoUrl, PHP_URL_HOST);

if ($logoDomain !== $expectedDomain) {
    echo "   ⚠️  Logo URL uses wrong domain: {$logoDomain} (expected: {$expectedDomain})\n";
} else {
    echo "   ✓ Logo URL uses correct domain\n";
}

if ($photoDomain !== $expectedDomain) {
    echo "   ⚠️  Photo URL uses wrong domain: {$photoDomain} (expected: {$expectedDomain})\n";
} else {
    echo "   ✓ Photo URL uses correct domain\n";
}

// 3. Check actual database records
echo "\n3. Checking actual database records...\n";
try {
    $companies = \App\Domain\Entities\Company::whereNotNull('logo_path')->limit(3)->get();
    if ($companies->count() > 0) {
        echo "   Found {$companies->count()} company(ies) with logos:\n";
        foreach ($companies as $company) {
            $apiUrl = $company->logo_url; // Uses asset() via getLogoUrlAttribute
            $path = $company->logo_path;
            echo "   - Company: {$company->name}\n";
            echo "     Path: {$path}\n";
            echo "     API URL: {$apiUrl}\n";
            $domain = parse_url($apiUrl, PHP_URL_HOST);
            if ($domain !== $expectedDomain) {
                echo "     ⚠️  Wrong domain in API URL!\n";
            }
        }
    } else {
        echo "   No companies with logos found\n";
    }
} catch (\Exception $e) {
    echo "   ⚠️  Error checking companies: " . $e->getMessage() . "\n";
}

try {
    $profiles = \App\Domain\Entities\WorkerProfile::whereNotNull('profile_photo_path')->limit(3)->get();
    if ($profiles->count() > 0) {
        echo "\n   Found {$profiles->count()} profile(s) with photos:\n";
        foreach ($profiles as $profile) {
            $path = $profile->profile_photo_path;
            $apiUrl = asset('storage/' . $path); // Simulate what API returns
            echo "   - Profile ID: {$profile->id}\n";
            echo "     Path: {$path}\n";
            echo "     API URL: {$apiUrl}\n";
            $domain = parse_url($apiUrl, PHP_URL_HOST);
            if ($domain !== $expectedDomain) {
                echo "     ⚠️  Wrong domain in API URL!\n";
            }
        }
    } else {
        echo "   No profiles with photos found\n";
    }
} catch (\Exception $e) {
    echo "   ⚠️  Error checking profiles: " . $e->getMessage() . "\n";
}

// 4. Recommendations
echo "\n========================================\n";
echo "Recommendations:\n";
echo "========================================\n\n";

if (strpos($appUrl, 'api.') !== false || $logoDomain !== $expectedDomain) {
    echo "🔧 FIX REQUIRED:\n";
    echo "1. Edit /var/www/api/laravel/.env\n";
    echo "2. Change: APP_URL=https://amaniyajobs.com\n";
    echo "   (NOT: https://api.amaniyajobs.com)\n";
    echo "3. Run: php artisan config:clear\n";
    echo "4. Run: php artisan config:cache\n";
    echo "5. Restart queue worker: sudo systemctl restart amaniya-queue\n";
    echo "\n";
    echo "Why: Storage files are served from the main domain (amaniyajobs.com),\n";
    echo "not the API subdomain. Laravel's asset() helper uses APP_URL to\n";
    echo "generate URLs, so it must match where files are actually served.\n";
} else {
    echo "✓ Configuration looks correct!\n";
    echo "\nIf images still don't display:\n";
    echo "1. Check browser console (F12) for errors\n";
    echo "2. Verify symlink: ls -la public/storage\n";
    echo "3. Check file permissions: chmod -R 775 storage\n";
}

echo "\n";
