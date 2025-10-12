<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Domain\Entities\WorkerProfile;
use App\Domain\Entities\User;

echo "Current Worker Profiles with Photos:\n";
echo "=====================================\n\n";

$profiles = WorkerProfile::whereNotNull('profile_photo_path')->with('user')->get();

foreach ($profiles as $profile) {
    echo "Profile ID: {$profile->id}\n";
    echo "User ID: {$profile->user_id}\n";
    if ($profile->user) {
        echo "User Email: {$profile->user->email}\n";
        echo "User Name: {$profile->user->name}\n";
    }
    echo "Photo Path: {$profile->profile_photo_path}\n";
    echo "Generated URL: " . asset('storage/' . $profile->profile_photo_path) . "\n";
    echo "----------------------------------------\n\n";
}

echo "All Users with Worker Profiles:\n";
echo "================================\n\n";

$allProfiles = WorkerProfile::with('user')->get();
foreach ($allProfiles as $profile) {
    echo "Profile ID: {$profile->id}\n";
    echo "User ID: {$profile->user_id}\n";
    if ($profile->user) {
        echo "User Email: {$profile->user->email}\n";
        echo "User Name: {$profile->user->name}\n";
    }
    echo "Has Photo: " . ($profile->profile_photo_path ? 'YES' : 'NO') . "\n";
    if ($profile->profile_photo_path) {
        echo "Photo Path: {$profile->profile_photo_path}\n";
    }
    echo "----------------------------------------\n\n";
}
