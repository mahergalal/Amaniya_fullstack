<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Enums\UserStatus;

// Generate a strong password
$password = bin2hex(random_bytes(16)) . 'A@1!'; // 32 random chars + special chars
// Or use a readable strong password
$readablePassword = 'SuperAdmin@2024!Secure123';

echo "Creating SuperAdmin user...\n";

try {
    // Check if user already exists
    $existingUser = User::where('email', 'superadmin@amaniya.com')->first();
    
    if ($existingUser) {
        echo "User already exists. Updating password...\n";
        $existingUser->password = Hash::make($readablePassword);
        $existingUser->role = 'super_admin';
        $existingUser->status = UserStatus::ACTIVE;
        $existingUser->email_verified_at = now();
        $existingUser->save();
        $existingUser->syncRoles(['super_admin']);
        echo "✓ Updated existing SuperAdmin user\n";
    } else {
        $user = User::create([
            'name' => 'Super Admin',
            'email' => 'superadmin@amaniya.com',
            'password' => Hash::make($readablePassword),
            'role' => 'super_admin',
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
        ]);
        
        $user->assignRole('super_admin');
        echo "✓ Created new SuperAdmin user\n";
    }
    
    echo "\n";
    echo "═══════════════════════════════════════════════\n";
    echo "SuperAdmin User Created Successfully!\n";
    echo "═══════════════════════════════════════════════\n";
    echo "Email: superadmin@amaniya.com\n";
    echo "Password: {$readablePassword}\n";
    echo "═══════════════════════════════════════════════\n";
    echo "\n";
    echo "⚠️  Please save this password in a secure location!\n";
    echo "\n";
    
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
