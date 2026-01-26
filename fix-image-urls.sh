#!/bin/bash
# Quick fix script for image URL issues
# Run this on the server: /var/www/api/laravel

echo "=========================================="
echo "Image URL Fix Script"
echo "=========================================="
echo ""

cd /var/www/api/laravel || exit 1

# 1. Check current APP_URL
echo "1. Checking APP_URL..."
APP_URL=$(grep "^APP_URL=" .env | cut -d '=' -f2)
echo "   Current APP_URL: $APP_URL"

if [[ "$APP_URL" != "https://amaniyajobs.com" ]]; then
    echo "   ⚠️  APP_URL is not set to https://amaniyajobs.com"
    echo "   Fixing..."
    sed -i 's|^APP_URL=.*|APP_URL=https://amaniyajobs.com|' .env
    echo "   ✓ Updated APP_URL in .env"
else
    echo "   ✓ APP_URL is correct"
fi

# 2. Clear all caches
echo ""
echo "2. Clearing Laravel caches..."
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
echo "   ✓ Caches cleared"

# 3. Rebuild config cache
echo ""
echo "3. Rebuilding config cache..."
php artisan config:cache
echo "   ✓ Config cache rebuilt"

# 4. Verify storage symlink
echo ""
echo "4. Verifying storage symlink..."
if [ -L "public/storage" ]; then
    echo "   ✓ Symlink exists: public/storage -> $(readlink public/storage)"
else
    echo "   ⚠️  Symlink missing, creating..."
    php artisan storage:link
    echo "   ✓ Symlink created"
fi

# 5. Test asset() helper
echo ""
echo "5. Testing asset() helper..."
php -r "
require 'vendor/autoload.php';
\$app = require_once 'bootstrap/app.php';
\$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo '   Test URL: ' . asset('storage/logos/test.jpg') . PHP_EOL;
\$domain = parse_url(asset('storage/logos/test.jpg'), PHP_URL_HOST);
if [ \"\$domain\" = \"amaniyajobs.com\" ]; then
    echo '   ✓ Asset URLs use correct domain' . PHP_EOL;
else
    echo '   ⚠️  Asset URLs use wrong domain: ' . \$domain . PHP_EOL;
fi
"

# 6. Restart queue worker
echo ""
echo "6. Restarting queue worker..."
if systemctl is-active --quiet amaniya-queue; then
    sudo systemctl restart amaniya-queue
    echo "   ✓ Queue worker restarted"
else
    echo "   ⚠️  Queue worker not running (this is OK if you're not using queues)"
fi

echo ""
echo "=========================================="
echo "Fix Complete!"
echo "=========================================="
echo ""
echo "Next steps:"
echo "1. Test an API endpoint that returns company/worker data"
echo "2. Check the 'logo_url' or 'profile_photo_url' in the response"
echo "3. Verify it uses 'https://amaniyajobs.com' domain"
echo "4. Clear browser cache and reload the frontend"
echo ""
