<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Domain\Entities\WorkerProfile;
use Illuminate\Support\Facades\Storage;

echo "Fixing Current User Photo Issue\n";
echo "================================\n\n";

// Find the user with name "test test" and email "testa@gmail.com" (User ID 39)
$profile = WorkerProfile::where('user_id', 39)->first();

if (!$profile) {
    echo "❌ Profile not found for User ID 39\n";
    exit(1);
}

echo "✅ Found profile for User ID 39 (testa@gmail.com)\n";
echo "Current photo path: " . ($profile->profile_photo_path ?: 'NULL') . "\n";

// Check what files exist
$existingFiles = Storage::disk('public')->files('profile-photos');
echo "\nAvailable photo files:\n";
foreach ($existingFiles as $file) {
    echo "- {$file}\n";
}

// If the profile doesn't have a photo path, assign the most recent one
if (!$profile->profile_photo_path) {
    if (!empty($existingFiles)) {
        $latestFile = end($existingFiles);
        $profile->profile_photo_path = $latestFile;
        $profile->save();
        echo "\n✅ Updated profile to use: {$latestFile}\n";
    } else {
        echo "\n❌ No photo files available\n";
    }
} else {
    // Check if the current photo file exists
    if (Storage::disk('public')->exists($profile->profile_photo_path)) {
        echo "\n✅ Current photo file exists: {$profile->profile_photo_path}\n";
    } else {
        echo "\n❌ Current photo file does not exist: {$profile->profile_photo_path}\n";
        
        // Assign a different file
        if (!empty($existingFiles)) {
            $alternativeFile = $existingFiles[0];
            $profile->profile_photo_path = $alternativeFile;
            $profile->save();
            echo "✅ Updated profile to use: {$alternativeFile}\n";
        }
    }
}

// Generate the URL
if ($profile->profile_photo_path) {
    $url = asset('storage/' . $profile->profile_photo_path);
    echo "\n📸 Generated URL: {$url}\n";
    
    // Test if the file exists
    $fileExists = Storage::disk('public')->exists($profile->profile_photo_path);
    echo "📁 File exists: " . ($fileExists ? 'YES' : 'NO') . "\n";
    
    if ($fileExists) {
        echo "\n🎉 SUCCESS! Your profile photo should now display correctly.\n";
        echo "Please refresh your browser page.\n";
    }
}

echo "\n========================================\n";
echo "Fix Complete!\n";
echo "========================================\n\n";
