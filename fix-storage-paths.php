<?php
/**
 * Fix storage paths in database that are missing directory prefixes
 * 
 * Usage: php fix-storage-paths.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

echo "========================================\n";
echo "Storage Paths Fix Script\n";
echo "========================================\n\n";

$fixed = 0;
$notFound = 0;
$alreadyCorrect = 0;

// Fix worker profile photos
echo "1. Fixing worker profile photos...\n";
$profiles = DB::table('worker_profiles')
    ->whereNotNull('profile_photo_path')
    ->get(['id', 'profile_photo_path']);

foreach ($profiles as $profile) {
    $path = $profile->profile_photo_path;
    $needsFix = false;
    $correctPath = $path;
    
    // Check if path is missing 'profile-photos/' prefix
    if (!str_starts_with($path, 'profile-photos/')) {
        // Check if file exists without prefix
        $filename = basename($path);
        if (Storage::disk('public')->exists($filename)) {
            // File exists in root, move it to correct location
            $newPath = "profile-photos/{$filename}";
            if (Storage::disk('public')->exists($newPath)) {
                echo "   ⚠️  Profile ID {$profile->id}: File already exists at correct path, updating DB\n";
                $correctPath = $newPath;
                $needsFix = true;
            } else {
                // Try to move file
                try {
                    Storage::disk('public')->move($filename, $newPath);
                    echo "   ✓ Profile ID {$profile->id}: Moved file from '{$path}' to '{$newPath}'\n";
                    $correctPath = $newPath;
                    $needsFix = true;
                } catch (\Exception $e) {
                    echo "   ⚠️  Profile ID {$profile->id}: Could not move file: " . $e->getMessage() . "\n";
                }
            }
        } else {
            // File doesn't exist, but path might be wrong
            $newPath = "profile-photos/{$path}";
            if (Storage::disk('public')->exists($newPath)) {
                echo "   ✓ Profile ID {$profile->id}: Found file at '{$newPath}', updating DB\n";
                $correctPath = $newPath;
                $needsFix = true;
            } else {
                echo "   ⚠️  Profile ID {$profile->id}: File not found at '{$path}' or '{$newPath}'\n";
                $notFound++;
            }
        }
    } else {
        // Path looks correct, verify file exists
        if (Storage::disk('public')->exists($path)) {
            $alreadyCorrect++;
        } else {
            echo "   ⚠️  Profile ID {$profile->id}: Path correct but file not found: {$path}\n";
            $notFound++;
        }
    }
    
    if ($needsFix) {
        DB::table('worker_profiles')
            ->where('id', $profile->id)
            ->update(['profile_photo_path' => $correctPath]);
        $fixed++;
    }
}

// Fix company logos
echo "\n2. Fixing company logos...\n";
$companies = DB::table('companies')
    ->whereNotNull('logo_path')
    ->get(['id', 'logo_path']);

foreach ($companies as $company) {
    $path = $company->logo_path;
    $needsFix = false;
    $correctPath = $path;
    
    // Check if path is missing 'logos/' prefix
    if (!str_starts_with($path, 'logos/')) {
        $filename = basename($path);
        if (Storage::disk('public')->exists($filename)) {
            $newPath = "logos/{$filename}";
            if (Storage::disk('public')->exists($newPath)) {
                echo "   ⚠️  Company ID {$company->id}: File already exists at correct path, updating DB\n";
                $correctPath = $newPath;
                $needsFix = true;
            } else {
                try {
                    Storage::disk('public')->move($filename, $newPath);
                    echo "   ✓ Company ID {$company->id}: Moved file from '{$path}' to '{$newPath}'\n";
                    $correctPath = $newPath;
                    $needsFix = true;
                } catch (\Exception $e) {
                    echo "   ⚠️  Company ID {$company->id}: Could not move file: " . $e->getMessage() . "\n";
                }
            }
        } else {
            $newPath = "logos/{$path}";
            if (Storage::disk('public')->exists($newPath)) {
                echo "   ✓ Company ID {$company->id}: Found file at '{$newPath}', updating DB\n";
                $correctPath = $newPath;
                $needsFix = true;
            } else {
                echo "   ⚠️  Company ID {$company->id}: File not found at '{$path}' or '{$newPath}'\n";
                $notFound++;
            }
        }
    } else {
        if (Storage::disk('public')->exists($path)) {
            $alreadyCorrect++;
        } else {
            echo "   ⚠️  Company ID {$company->id}: Path correct but file not found: {$path}\n";
            $notFound++;
        }
    }
    
    if ($needsFix) {
        DB::table('companies')
            ->where('id', $company->id)
            ->update(['logo_path' => $correctPath]);
        $fixed++;
    }
}

// Summary
echo "\n========================================\n";
echo "Summary:\n";
echo "========================================\n";
echo "Fixed: {$fixed}\n";
echo "Already correct: {$alreadyCorrect}\n";
echo "Not found: {$notFound}\n";
echo "\n";

if ($fixed > 0) {
    echo "✓ Database paths have been updated!\n";
    echo "Next steps:\n";
    echo "1. Clear Laravel cache: php artisan cache:clear\n";
    echo "2. Test image loading in frontend\n";
} else if ($notFound > 0) {
    echo "⚠️  Some files are missing. Users may need to re-upload their photos.\n";
} else {
    echo "✓ All paths are correct!\n";
}

echo "\n";
