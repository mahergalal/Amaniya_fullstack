<?php

/**
 * Fix Profile Photo Database Script
 * 
 * This script checks and fixes profile photo paths in the database
 */

// Bootstrap Laravel
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Domain\Entities\WorkerProfile;
use Illuminate\Support\Facades\Storage;

echo "\n==========================================\n";
echo "Profile Photo Database Fix\n";
echo "==========================================\n\n";

// 1. Check current profile photo paths in database
echo "1. Checking current profile photo paths in database...\n";
$profiles = WorkerProfile::whereNotNull('profile_photo_path')->get();

if ($profiles->isEmpty()) {
    echo "   No profile photos found in database\n";
} else {
    foreach ($profiles as $profile) {
        echo "   Profile ID: {$profile->id}, User ID: {$profile->user_id}\n";
        echo "   Database Path: {$profile->profile_photo_path}\n";
        
        // Check if file exists in storage
        $fileExists = Storage::disk('public')->exists($profile->profile_photo_path);
        echo "   File Exists: " . ($fileExists ? 'YES' : 'NO') . "\n";
        
        if ($fileExists) {
            $url = asset('storage/' . $profile->profile_photo_path);
            echo "   Generated URL: {$url}\n";
        }
        echo "\n";
    }
}

// 2. Check what files actually exist in storage
echo "2. Checking what files exist in storage...\n";
$existingFiles = Storage::disk('public')->files('profile-photos');
echo "   Found " . count($existingFiles) . " files:\n";
foreach ($existingFiles as $file) {
    $size = Storage::disk('public')->size($file);
    $sizeKB = round($size / 1024, 2);
    echo "   - {$file} ({$sizeKB} KB)\n";
}

// 3. Find profiles without valid photos and suggest fixes
echo "\n3. Analyzing and suggesting fixes...\n";
foreach ($profiles as $profile) {
    $fileExists = Storage::disk('public')->exists($profile->profile_photo_path);
    
    if (!$fileExists) {
        echo "   ❌ Profile ID {$profile->id} has invalid photo path: {$profile->profile_photo_path}\n";
        
        // Find the most recent photo for this user (if any)
        $userPhotos = collect($existingFiles)->filter(function($file) use ($profile) {
            // You might want to implement a more sophisticated matching here
            // For now, let's just suggest the most recent file
            return true;
        });
        
        if ($userPhotos->isNotEmpty()) {
            $suggestedFile = $userPhotos->last();
            echo "   💡 Suggested fix: Update to {$suggestedFile}\n";
            
            // Ask if we should fix it
            echo "   🔧 Would you like to update this profile? (y/n): ";
            $handle = fopen("php://stdin", "r");
            $line = fgets($handle);
            $shouldUpdate = trim($line) === 'y';
            fclose($handle);
            
            if ($shouldUpdate) {
                $profile->profile_photo_path = $suggestedFile;
                $profile->save();
                echo "   ✅ Updated profile ID {$profile->id} to use {$suggestedFile}\n";
            }
        } else {
            echo "   ⚠️  No alternative photos found for this profile\n";
        }
    } else {
        echo "   ✅ Profile ID {$profile->id} has valid photo: {$profile->profile_photo_path}\n";
    }
}

// 4. Test URL generation
echo "\n4. Testing URL generation...\n";
foreach ($profiles as $profile) {
    if ($profile->profile_photo_path) {
        $url = asset('storage/' . $profile->profile_photo_path);
        echo "   Profile {$profile->id}: {$url}\n";
    }
}

echo "\n==========================================\n";
echo "Fix Complete!\n";
echo "==========================================\n\n";

echo "Next Steps:\n";
echo "1. Refresh your browser page\n";
echo "2. Try uploading a new photo to test the system\n";
echo "3. Check that the new photo displays correctly\n\n";
