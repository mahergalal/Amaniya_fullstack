<?php

/**
 * Profile Photo Storage Verification Script
 * 
 * This script verifies that the profile photo storage is properly configured.
 * Run this from the project root: php tests/verify-profile-photo-storage.php
 */

// Bootstrap Laravel
require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;

echo "\n==========================================\n";
echo "Profile Photo Storage Verification\n";
echo "==========================================\n\n";

// 1. Check if storage disk is configured
echo "1. Checking storage disk configuration...\n";
try {
    $disk = Storage::disk('public');
    echo "   ✓ Public disk is configured\n";
    echo "   - Root: " . $disk->path('') . "\n";
} catch (\Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}

// 2. Check if storage directories exist
echo "\n2. Checking storage directories...\n";
$requiredDirs = [
    'storage/app/public',
    'storage/app/public/profile-photos',
];

foreach ($requiredDirs as $dir) {
    if (File::exists(base_path($dir))) {
        echo "   ✓ {$dir} exists\n";
    } else {
        echo "   ✗ {$dir} does not exist\n";
        echo "   Creating directory...\n";
        File::makeDirectory(base_path($dir), 0755, true);
        echo "   ✓ Directory created\n";
    }
}

// 3. Check if symbolic link exists
echo "\n3. Checking symbolic link...\n";
$linkPath = public_path('storage');
if (File::exists($linkPath)) {
    echo "   ✓ public/storage symlink exists\n";
    
    // Check if it's actually a link
    if (is_link($linkPath)) {
        $target = readlink($linkPath);
        echo "   - Points to: {$target}\n";
    } else {
        echo "   ! Warning: public/storage exists but is not a symbolic link\n";
    }
} else {
    echo "   ✗ public/storage symlink does not exist\n";
    echo "   Please run: php artisan storage:link\n";
}

// 4. Check directory permissions
echo "\n4. Checking directory permissions...\n";
$storageDir = storage_path('app/public');
if (is_writable($storageDir)) {
    echo "   ✓ storage/app/public is writable\n";
} else {
    echo "   ✗ storage/app/public is not writable\n";
    echo "   Please fix permissions:\n";
    echo "   - Linux/Mac: chmod -R 775 storage/\n";
    echo "   - Windows: Ensure your web server user has write access\n";
}

// 5. Test file upload
echo "\n5. Testing file operations...\n";
try {
    $testFile = 'profile-photos/test-' . time() . '.txt';
    $content = 'Test file for profile photo storage verification';
    
    // Write test file
    Storage::disk('public')->put($testFile, $content);
    echo "   ✓ Can write files\n";
    
    // Check if file exists
    if (Storage::disk('public')->exists($testFile)) {
        echo "   ✓ Can verify file existence\n";
    } else {
        echo "   ✗ Cannot verify file existence\n";
    }
    
    // Generate URL
    $url = asset('storage/' . $testFile);
    echo "   ✓ Generated URL: {$url}\n";
    
    // Clean up test file
    Storage::disk('public')->delete($testFile);
    echo "   ✓ Can delete files\n";
    
} catch (\Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// 6. Check existing profile photos
echo "\n6. Checking existing profile photos...\n";
try {
    $photos = Storage::disk('public')->files('profile-photos');
    echo "   Found " . count($photos) . " profile photo(s)\n";
    
    if (count($photos) > 0) {
        echo "   Latest photos:\n";
        $latestPhotos = array_slice($photos, -5); // Show last 5
        foreach ($latestPhotos as $photo) {
            $size = Storage::disk('public')->size($photo);
            $sizeKB = round($size / 1024, 2);
            echo "   - {$photo} ({$sizeKB} KB)\n";
        }
    }
} catch (\Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// 7. Check APP_URL configuration
echo "\n7. Checking APP_URL configuration...\n";
$appUrl = config('app.url');
echo "   APP_URL: {$appUrl}\n";
if (empty($appUrl) || $appUrl === 'http://localhost') {
    echo "   ! Warning: APP_URL should be set to your actual application URL\n";
    echo "   Update .env file: APP_URL=http://localhost:8000\n";
} else {
    echo "   ✓ APP_URL is configured\n";
}

// 8. Test asset helper
echo "\n8. Testing asset helper...\n";
$testAssetUrl = asset('storage/profile-photos/test.jpg');
echo "   Example URL: {$testAssetUrl}\n";
if (str_starts_with($testAssetUrl, 'http')) {
    echo "   ✓ Asset helper generates full URLs\n";
} else {
    echo "   ! Warning: Asset helper might not be generating full URLs\n";
}

// Summary
echo "\n==========================================\n";
echo "Verification Complete!\n";
echo "==========================================\n\n";

echo "Next Steps:\n";
echo "1. If symlink doesn't exist: php artisan storage:link\n";
echo "2. If permissions issues: chmod -R 775 storage/\n";
echo "3. Test upload from frontend\n";
echo "4. Check browser console for any errors\n\n";

echo "Expected URL format:\n";
echo "{$appUrl}/storage/profile-photos/FILENAME.jpg\n\n";

