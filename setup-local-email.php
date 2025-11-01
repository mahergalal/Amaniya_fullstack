<?php

/**
 * Local Email Configuration Setup Script
 * 
 * This script configures your .env file for local email testing.
 * Choose between:
 * 1. Log driver (emails logged to storage/logs/laravel.log)
 * 2. Mailtrap (test emails in Mailtrap inbox)
 */

$envFile = '.env';

// Check if .env file exists
if (!file_exists($envFile)) {
    echo "❌ Error: .env file not found!\n";
    echo "Please create a .env file first by copying .env.example\n";
    exit(1);
}

echo "📧 Local Email Configuration Setup\n";
echo "===================================\n\n";

echo "Choose your email testing method:\n";
echo "1. Log Driver (Simple - emails logged to logs)\n";
echo "2. Mailtrap (Recommended - test emails in Mailtrap inbox)\n";
echo "3. Cancel\n\n";

$choice = readline("Enter your choice (1-3): ");

if ($choice == '3') {
    echo "Cancelled.\n";
    exit(0);
}

$envContent = file_get_contents($envFile);

// Remove existing mail configuration
$patterns = [
    '/^MAIL_MAILER=.*$/m',
    '/^MAIL_HOST=.*$/m',
    '/^MAIL_PORT=.*$/m',
    '/^MAIL_USERNAME=.*$/m',
    '/^MAIL_PASSWORD=.*$/m',
    '/^MAIL_ENCRYPTION=.*$/m',
    '/^MAIL_FROM_ADDRESS=.*$/m',
    '/^MAIL_FROM_NAME=.*$/m',
];

foreach ($patterns as $pattern) {
    $envContent = preg_replace($pattern, '', $envContent);
}

// Add new configuration based on choice
if ($choice == '1') {
    // Log Driver Configuration
    $mailConfig = "\n# Mail Configuration - Log Driver (Local Development)\n";
    $mailConfig .= "MAIL_MAILER=log\n";
    $mailConfig .= "MAIL_HOST=127.0.0.1\n";
    $mailConfig .= "MAIL_PORT=2525\n";
    $mailConfig .= "MAIL_USERNAME=null\n";
    $mailConfig .= "MAIL_PASSWORD=null\n";
    $mailConfig .= "MAIL_ENCRYPTION=null\n";
    $mailConfig .= "MAIL_FROM_ADDRESS=\"noreply@amaniya.local\"\n";
    $mailConfig .= "MAIL_FROM_NAME=\"Amaniya\"\n";
    
    echo "\n✅ Configured for Log Driver\n";
    echo "📝 Emails will be logged to: storage/logs/laravel.log\n";
    echo "💡 To view emails, run: tail -f storage/logs/laravel.log\n";
    
} elseif ($choice == '2') {
    // Mailtrap Configuration
    echo "\n📬 Mailtrap Setup\n";
    echo "-----------------\n";
    echo "1. Sign up for free at: https://mailtrap.io/\n";
    echo "2. Go to Email Testing > Inboxes > Select your inbox\n";
    echo "3. Go to SMTP Settings and copy your credentials\n\n";
    
    $mailtrapUsername = readline("Enter Mailtrap Username: ");
    $mailtrapPassword = readline("Enter Mailtrap Password: ");
    
    if (empty($mailtrapUsername) || empty($mailtrapPassword)) {
        echo "❌ Error: Username and password are required!\n";
        exit(1);
    }
    
    $mailConfig = "\n# Mail Configuration - Mailtrap (Local Development)\n";
    $mailConfig .= "MAIL_MAILER=smtp\n";
    $mailConfig .= "MAIL_HOST=smtp.mailtrap.io\n";
    $mailConfig .= "MAIL_PORT=2525\n";
    $mailConfig .= "MAIL_USERNAME=\"{$mailtrapUsername}\"\n";
    $mailConfig .= "MAIL_PASSWORD=\"{$mailtrapPassword}\"\n";
    $mailConfig .= "MAIL_ENCRYPTION=tls\n";
    $mailConfig .= "MAIL_FROM_ADDRESS=\"noreply@amaniya.local\"\n";
    $mailConfig .= "MAIL_FROM_NAME=\"Amaniya\"\n";
    
    echo "\n✅ Configured for Mailtrap\n";
    echo "📬 Emails will be sent to your Mailtrap inbox\n";
    
} else {
    echo "❌ Invalid choice!\n";
    exit(1);
}

// Append mail configuration to .env
$envContent .= $mailConfig;

// Ensure APP_URL is set for local development
if (!preg_match('/^APP_URL=/m', $envContent)) {
    $envContent .= "\n# Application URL (for email links)\n";
    $envContent .= "APP_URL=http://localhost:8000\n";
} else {
    // Update APP_URL if it's not set to localhost
    $envContent = preg_replace(
        '/^APP_URL=.*$/m',
        'APP_URL=http://localhost:8000',
        $envContent
    );
}

// Save .env file
file_put_contents($envFile, $envContent);

echo "\n✅ Email configuration saved to .env file!\n";
echo "\n📋 Next Steps:\n";
echo "1. Make sure your queue worker is running:\n";
echo "   php artisan queue:work\n";
echo "\n2. Test email notifications:\n";
echo "   - Create a job as a company admin\n";
echo "   - Or submit a job application\n";
echo "   - Check your email (log file or Mailtrap inbox)\n";
echo "\n3. Clear config cache:\n";
echo "   php artisan config:clear\n";
echo "\n";

