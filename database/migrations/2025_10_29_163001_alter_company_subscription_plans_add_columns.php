<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_subscription_plans', function (Blueprint $table) {
            if (!Schema::hasColumn('company_subscription_plans', 'name')) {
                $table->string('name');
            }
            if (!Schema::hasColumn('company_subscription_plans', 'slug')) {
                $table->string('slug')->unique();
            }
            if (!Schema::hasColumn('company_subscription_plans', 'description')) {
                $table->text('description')->nullable();
            }
            if (!Schema::hasColumn('company_subscription_plans', 'price')) {
                $table->decimal('price', 10, 2)->default(0);
            }
            if (!Schema::hasColumn('company_subscription_plans', 'duration_months')) {
                $table->integer('duration_months')->default(1);
            }
            if (!Schema::hasColumn('company_subscription_plans', 'priority_order')) {
                $table->integer('priority_order')->default(0);
            }
            if (!Schema::hasColumn('company_subscription_plans', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
            if (!Schema::hasColumn('company_subscription_plans', 'features')) {
                $table->json('features')->nullable();
            }
            if (!Schema::hasColumn('company_subscription_plans', 'job_posts_limit')) {
                $table->integer('job_posts_limit')->default(0);
            }
            if (!Schema::hasColumn('company_subscription_plans', 'profile_views_limit')) {
                $table->integer('profile_views_limit')->default(0);
            }
            if (!Schema::hasColumn('company_subscription_plans', 'cv_downloads_limit')) {
                $table->integer('cv_downloads_limit')->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('company_subscription_plans', function (Blueprint $table) {
            // No-op for safety
        });
    }
};


