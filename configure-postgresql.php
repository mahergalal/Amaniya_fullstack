<?php

/**
 * PostgreSQL Configuration Script for Amaniya Job Platform
 * 
 * This script updates the .env file to use PostgreSQL database connection
 */

$envFile = '.env';

// Check if .env file exists, if not create it
if (!file_exists($envFile)) {
    echo "⚠️  .env file not found. Creating a new one...\n";
    
    $envContent = "APP_NAME=Amaniya
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_TIMEZONE=UTC
APP_URL=http://localhost

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

APP_MAINTENANCE_DRIVER=file
APP_MAINTENANCE_STORE=database

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=debug

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=amaniya
DB_USERNAME=postgres
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database

CACHE_STORE=database
CACHE_PREFIX=

MEMCACHED_HOST=127.0.0.1

REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=log
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS=\"hello@example.com\"
MAIL_FROM_NAME=\"\${APP_NAME}\"

AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=
AWS_USE_PATH_STYLE_ENDPOINT=false

VITE_APP_NAME=\"\${APP_NAME}\"";
    
    file_put_contents($envFile, $envContent);
    echo "✅ .env file created with PostgreSQL configuration\n";
} else {
    $envContent = file_get_contents($envFile);
    
    // Database configuration for PostgreSQL
    $postgresConfig = [
        'DB_CONNECTION=sqlite' => 'DB_CONNECTION=pgsql',
        'DB_CONNECTION=mysql' => 'DB_CONNECTION=pgsql',
        'DB_DATABASE=database/database.sqlite' => 'DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=amaniya
DB_USERNAME=postgres
DB_PASSWORD=',
        'DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=amaniya
DB_USERNAME=root
DB_PASSWORD=' => 'DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=amaniya
DB_USERNAME=postgres
DB_PASSWORD='
    ];
    
    // Update the environment file
    foreach ($postgresConfig as $search => $replace) {
        if (strpos($envContent, $search) !== false) {
            $envContent = str_replace($search, $replace, $envContent);
        }
    }
    
    // Write the updated content back to .env
    file_put_contents($envFile, $envContent);
    echo "✅ Database configuration updated to use PostgreSQL\n";
}

echo "📝 Database: amaniya\n";
echo "🔗 Host: 127.0.0.1:5432\n";
echo "👤 Username: postgres\n";
echo "🔑 Password: (empty - update if needed)\n";
echo "\n";
echo "⚠️  Please ensure:\n";
echo "   1. PostgreSQL server is running\n";
echo "   2. Database 'amaniya' exists\n";
echo "   3. Update DB_PASSWORD in .env if needed\n";
echo "   4. Install PostgreSQL PHP extension: sudo apt-get install php-pgsql (Ubuntu/Debian)\n";
echo "   5. Or install via Homebrew: brew install php@8.2-pgsql (macOS)\n";
echo "\n";
echo "🚀 Run 'php artisan migrate:fresh --seed' to set up the database\n";
echo "📦 Run 'composer install' to install PostgreSQL dependencies\n";

