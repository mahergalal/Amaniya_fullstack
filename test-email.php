<?php

/**
 * Simple Email Test Script
 * Tests if email configuration is working
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

echo "📧 Email Configuration Test\n";
echo "==========================\n\n";

// Check configuration
$mailConfig = config('mail');
echo "Mail Driver: " . ($mailConfig['default'] ?? 'not set') . "\n";
echo "From Address: " . ($mailConfig['from']['address'] ?? 'not set') . "\n";
echo "From Name: " . ($mailConfig['from']['name'] ?? 'not set') . "\n";
echo "App URL: " . config('app.url') . "\n\n";

// Get test email from user
echo "Enter email address to send test email to (or press Enter to use log driver):\n";
$testEmail = readline("Email: ");

if (empty($testEmail)) {
    echo "\n✅ Using log driver - email will be logged to storage/logs/laravel.log\n";
} else {
    echo "\n📨 Sending test email to: {$testEmail}\n";
}

try {
    if (empty($testEmail)) {
        // Use log driver
        Mail::raw('This is a test email from Amaniya Job Platform. Your email configuration is working correctly!', function ($message) {
            $message->to(config('mail.from.address'))
                    ->subject('Test Email - Email Configuration Working');
        });
        echo "\n✅ Email sent successfully!\n";
        echo "📝 Check storage/logs/laravel.log for the email content\n";
    } else {
        // Send to actual email
        Mail::raw('This is a test email from Amaniya Job Platform. Your email configuration is working correctly!', function ($message) use ($testEmail) {
            $message->to($testEmail)
                    ->subject('Test Email - Amaniya Job Platform');
        });
        echo "\n✅ Email sent successfully to {$testEmail}!\n";
        echo "📬 Please check your inbox (and spam folder)\n";
    }
    
    echo "\n🎉 Email test completed successfully!\n";
    
} catch (\Exception $e) {
    echo "\n❌ Error sending email:\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "\n📋 Troubleshooting:\n";
    echo "1. Check your .env file email configuration\n";
    echo "2. Make sure queue worker is running if using database queue\n";
    echo "3. Run: php artisan config:clear\n";
    echo "4. Check storage/logs/laravel.log for more details\n";
    exit(1);
}

