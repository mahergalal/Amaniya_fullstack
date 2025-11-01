<?php

/**
 * Simple Email Test Script
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Mail;

echo "📧 Email Configuration Test\n";
echo str_repeat("=", 50) . "\n\n";

// Show current configuration
echo "Current Email Configuration:\n";
echo "- Driver: " . config('mail.default') . "\n";
echo "- From: " . config('mail.from.name') . " <" . config('mail.from.address') . ">\n";
echo "- App URL: " . config('app.url') . "\n\n";

// Send test email
echo "Sending test email...\n";

try {
    Mail::raw('This is a test email from Amaniya Job Platform. Your email configuration is working correctly!', function ($message) {
        $message->to(config('mail.from.address'))
                ->subject('✅ Test Email - Email Configuration Working');
    });
    
    echo "\n✅ Email sent successfully!\n\n";
    
    if (config('mail.default') === 'log') {
        echo "📝 Using Log Driver:\n";
        echo "   Email content has been logged to: storage/logs/laravel.log\n";
        echo "   Look for 'Message-ID' in the log file to find the email.\n\n";
        echo "   To view the last email, run:\n";
        echo "   Get-Content storage/logs/laravel.log -Tail 100 | Select-String -Pattern 'Message-ID|From:|To:|Subject:' -Context 0,15\n";
    } else {
        echo "📬 Email sent via " . config('mail.default') . " driver.\n";
        echo "   Please check your email inbox (and spam folder).\n";
    }
    
    echo "\n🎉 Email test completed successfully!\n";
    
} catch (\Exception $e) {
    echo "\n❌ Error sending email:\n";
    echo "   " . $e->getMessage() . "\n\n";
    echo "📋 Troubleshooting:\n";
    echo "   1. Check your .env file email configuration\n";
    echo "   2. Make sure queue worker is running: php artisan queue:work\n";
    echo "   3. Run: php artisan config:clear\n";
    echo "   4. Check storage/logs/laravel.log for more details\n";
    exit(1);
}

