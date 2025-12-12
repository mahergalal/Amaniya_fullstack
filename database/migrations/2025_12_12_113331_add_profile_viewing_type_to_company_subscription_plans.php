<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_subscription_plans', function (Blueprint $table) {
            if (!Schema::hasColumn('company_subscription_plans', 'profile_viewing_type')) {
                $table->enum('profile_viewing_type', ['applied_only', 'all_workers'])->default('applied_only')->after('cv_downloads_limit');
            }
        });
    }

    public function down(): void
    {
        Schema::table('company_subscription_plans', function (Blueprint $table) {
            if (Schema::hasColumn('company_subscription_plans', 'profile_viewing_type')) {
                $table->dropColumn('profile_viewing_type');
            }
        });
    }
};
