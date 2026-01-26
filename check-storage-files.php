<?php
/**
 * Check if storage files actually exist and verify symlink
 * 
 * Usage: php check-storage-files.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Storage;

echo "========================================\n";
echo "Storage Files Diagnostic Tool\n";
echo "========================================\n\n";

// 1. Check symlink
echo "1. Checking storage symlink...\n";
$symlinkPath = public_path('storage');
if (is_link($symlinkPath)) {
    $target = readlink($symlinkPath);
    echo "   ✓ Symlink exists: {$symlinkPath} -> {$target}\n";
    
    // Check if target exists
    if (file_exists($target)) {
        echo "   ✓ Target directory exists\n";
    } else {
        echo "   ⚠️  Target directory does NOT exist: {$target}\n";
    }
    
    // Check if symlink is readable
    if (is_readable($symlinkPath)) {
        echo "   ✓ Symlink is readable\n";
    } else {
        echo "   ⚠️  Symlink is NOT readable (permissions issue)\n";
    }
} else if (is_dir($symlinkPath)) {
    echo "   ⚠️  {$symlinkPath} is a directory, not a symlink!\n";
    echo "   Run: php artisan storage:link\n";
} else {
    echo "   ⚠️  Symlink does NOT exist at: {$symlinkPath}\n";
    echo "   Run: php artisan storage:link\n";
}

// 2. Check storage directories
echo "\n2. Checking storage directories...\n";
$directories = ['profile-photos', 'logos', 'cvs', 'cover-photos'];
foreach ($directories as $dir) {
    $fullPath = storage_path("app/public/{$dir}");
    if (is_dir($fullPath)) {
        $fileCount = count(glob($fullPath . '/*'));
        echo "   ✓ {$dir}/ exists ({$fileCount} files)\n";
    } else {
        echo "   ⚠️  {$dir}/ does NOT exist\n";
    }
}

// 3. Check specific file mentioned in error
echo "\n3. Checking specific file from error...\n";
$testFile = 'profile-photos/fT763OLepWppWza35hK6xv51PLyNJ1GQjhCfT9FL.jpg';
$exists = Storage::disk('public')->exists($testFile);
echo "   File: {$testFile}\n";
if ($exists) {
    echo "   ✓ File exists in storage\n";
    $fullPath = Storage::disk('public')->path($testFile);
    echo "   Full path: {$fullPath}\n";
    
    // Check if accessible via symlink
    $symlinkFile = public_path("storage/{$testFile}");
    if (file_exists($symlinkFile)) {
        echo "   ✓ File accessible via symlink\n";
    } else {
        echo "   ⚠️  File NOT accessible via symlink: {$symlinkFile}\n";
    }
} else {
    echo "   ⚠️  File does NOT exist in storage\n";
    
    // List files in profile-photos directory
    $files = Storage::disk('public')->files('profile-photos');
    if (count($files) > 0) {
        echo "   Found " . count($files) . " files in profile-photos/:\n";
        foreach (array_slice($files, 0, 5) as $file) {
            echo "     - {$file}\n";
        }
        if (count($files) > 5) {
            echo "     ... and " . (count($files) - 5) . " more\n";
        }
    } else {
        echo "   No files found in profile-photos/ directory\n";
    }
}

// 4. Check database records
echo "\n4. Checking database records...\n";
try {
    $profiles = \App\Domain\Entities\WorkerProfile::whereNotNull('profile_photo_path')
        ->limit(5)
        ->get(['id', 'profile_photo_path']);
    
    if ($profiles->count() > 0) {
        echo "   Found {$profiles->count()} profile(s) with photos:\n";
        foreach ($profiles as $profile) {
            $path = $profile->profile_photo_path;
            $exists = Storage::disk('public')->exists($path);
            $status = $exists ? '✓' : '⚠️';
            echo "   {$status} Profile ID {$profile->id}: {$path}\n";
            
            if (!$exists) {
                // Check if file exists without directory prefix
                $filename = basename($path);
                $directExists = Storage::disk('public')->exists($filename);
                if ($directExists) {
                    echo "     ⚠️  File exists as '{$filename}' (missing directory prefix!)\n";
                }
            }
        }
    } else {
        echo "   No profiles with photos found in database\n";
    }
} catch (\Exception $e) {
    echo "   ⚠️  Error checking database: " . $e->getMessage() . "\n";
}

// 5. Check file permissions
echo "\n5. Checking file permissions...\n";
$storagePath = storage_path('app/public');
$publicStoragePath = public_path('storage');

if (is_dir($storagePath)) {
    $perms = substr(sprintf('%o', fileperms($storagePath)), -4);
    echo "   storage/app/public permissions: {$perms}\n";
}

if (file_exists($publicStoragePath)) {
    $perms = substr(sprintf('%o', fileperms($publicStoragePath)), -4);
    echo "   public/storage permissions: {$perms}\n";
}

// 6. Recommendations
echo "\n========================================\n";
echo "Recommendations:\n";
echo "========================================\n\n";

if (!is_link($symlinkPath)) {
    echo "🔧 FIX REQUIRED:\n";
    echo "1. Create symlink: php artisan storage:link\n";
    echo "2. Verify: ls -la public/storage\n";
    echo "3. Should show: storage -> ../storage/app/public\n";
} else {
    $testFile = 'profile-photos/fT763OLepWppWza35hK6xv51PLyNJ1GQjhCfT9FL.jpg';
    if (!Storage::disk('public')->exists($testFile)) {
        echo "⚠️  ISSUE FOUND:\n";
        echo "The file '{$testFile}' does not exist in storage.\n";
        echo "Possible causes:\n";
        echo "1. File was uploaded but path stored incorrectly in database\n";
        echo "2. File was deleted but database record not updated\n";
        echo "3. File is in wrong location (check if it's in root of storage/app/public/)\n";
        echo "\n";
        echo "To fix:\n";
        echo "1. Check if file exists: ls -la storage/app/public/profile-photos/\n";
        echo "2. Check database: SELECT id, profile_photo_path FROM worker_profiles WHERE profile_photo_path LIKE '%fT763OLepWppWza35hK6xv51PLyNJ1GQjhCfT9FL%';\n";
        echo "3. If path is wrong, update database or re-upload the photo\n";
    } else {
        echo "✓ Configuration looks correct!\n";
        echo "\nIf files still don't load:\n";
        echo "1. Check Nginx configuration for /storage/ path\n";
        echo "2. Check file permissions: chmod -R 755 storage/app/public\n";
        echo "3. Check web server user can read files\n";
    }
}

echo "\n";
