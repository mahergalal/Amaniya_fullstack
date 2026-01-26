#!/bin/bash
# Test script to check what URLs the API actually returns
# Run this on the server: /var/www/api/laravel

echo "=========================================="
echo "API Response Test"
echo "=========================================="
echo ""

cd /var/www/api/laravel || exit 1

# Get a company with a logo
echo "1. Testing Company API response..."
COMPANY_ID=$(php -r "
require 'vendor/autoload.php';
\$app = require_once 'bootstrap/app.php';
\$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
\$company = \App\Domain\Entities\Company::whereNotNull('logo_path')->first();
if (\$company) {
    echo \$company->id;
} else {
    echo 'none';
}
")

if [ "$COMPANY_ID" != "none" ]; then
    echo "   Found company ID: $COMPANY_ID"
    echo ""
    echo "   Testing Company model directly:"
    php -r "
    require 'vendor/autoload.php';
    \$app = require_once 'bootstrap/app.php';
    \$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    \$company = \App\Domain\Entities\Company::find($COMPANY_ID);
    if (\$company) {
        echo '   Logo path: ' . \$company->logo_path . PHP_EOL;
        echo '   Logo URL (via accessor): ' . \$company->logo_url . PHP_EOL;
        echo '   Domain in URL: ' . parse_url(\$company->logo_url, PHP_URL_HOST) . PHP_EOL;
    }
    "
    echo ""
    echo "   Testing CompanyResource (what API returns):"
    php -r "
    require 'vendor/autoload.php';
    \$app = require_once 'bootstrap/app.php';
    \$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    \$company = \App\Domain\Entities\Company::find($COMPANY_ID);
    if (\$company) {
        \$resource = new \App\Http\Resources\CompanyResource(\$company);
        \$data = \$resource->toArray(new \Illuminate\Http\Request());
        echo '   logo_path: ' . (\$data['logo_path'] ?? 'null') . PHP_EOL;
        echo '   logo_url: ' . (\$data['logo_url'] ?? 'null') . PHP_EOL;
        if (isset(\$data['logo_url'])) {
            echo '   Domain in logo_url: ' . parse_url(\$data['logo_url'], PHP_URL_HOST) . PHP_EOL;
        }
    }
    "
else
    echo "   No companies with logos found"
fi

echo ""
echo "2. Testing Worker Profile API response..."
PROFILE_ID=$(php -r "
require 'vendor/autoload.php';
\$app = require_once 'bootstrap/app.php';
\$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
\$profile = \App\Domain\Entities\WorkerProfile::whereNotNull('profile_photo_path')->first();
if (\$profile) {
    echo \$profile->id;
} else {
    echo 'none';
}
")

if [ "$PROFILE_ID" != "none" ]; then
    echo "   Found profile ID: $PROFILE_ID"
    echo ""
    echo "   Testing WorkerProfile model directly:"
    php -r "
    require 'vendor/autoload.php';
    \$app = require_once 'bootstrap/app.php';
    \$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    \$profile = \App\Domain\Entities\WorkerProfile::find($PROFILE_ID);
    if (\$profile) {
        echo '   Photo path: ' . \$profile->profile_photo_path . PHP_EOL;
        \$photoUrl = asset('storage/' . \$profile->profile_photo_path);
        echo '   Photo URL (via asset): ' . \$photoUrl . PHP_EOL;
        echo '   Domain in URL: ' . parse_url(\$photoUrl, PHP_URL_HOST) . PHP_EOL;
    }
    "
else
    echo "   No profiles with photos found"
fi

echo ""
echo "=========================================="
echo "Test Complete!"
echo "=========================================="
echo ""
echo "If the URLs show the correct domain (amaniyajobs.com),"
echo "the backend is working correctly. The issue is likely:"
echo "1. Browser cache showing old broken URLs"
echo "2. Frontend using cached API responses"
echo "3. Need to rebuild frontend with correct environment"
echo ""
