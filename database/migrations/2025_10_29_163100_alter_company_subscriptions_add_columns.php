<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_subscriptions', function (Blueprint $table) {
            if (!Schema::hasColumn('company_subscriptions', 'company_id')) {
                $table->unsignedBigInteger('company_id')->index();
            }
            if (!Schema::hasColumn('company_subscriptions', 'company_subscription_plan_id')) {
                $table->unsignedBigInteger('company_subscription_plan_id')->index();
            }
            if (!Schema::hasColumn('company_subscriptions', 'starts_at')) {
                $table->timestamp('starts_at')->nullable();
            }
            if (!Schema::hasColumn('company_subscriptions', 'expires_at')) {
                $table->timestamp('expires_at')->nullable();
            }
            if (!Schema::hasColumn('company_subscriptions', 'status')) {
                $table->string('status')->default('active');
            }
            if (!Schema::hasColumn('company_subscriptions', 'amount_paid')) {
                $table->decimal('amount_paid', 10, 2)->default(0);
            }
            if (!Schema::hasColumn('company_subscriptions', 'payment_method')) {
                $table->string('payment_method')->nullable();
            }
            if (!Schema::hasColumn('company_subscriptions', 'transaction_id')) {
                $table->string('transaction_id')->nullable();
            }
            if (!Schema::hasColumn('company_subscriptions', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable();
            }
            if (!Schema::hasColumn('company_subscriptions', 'cancellation_reason')) {
                $table->string('cancellation_reason')->nullable();
            }
            if (!Schema::hasColumn('company_subscriptions', 'jobs_posted_count')) {
                $table->integer('jobs_posted_count')->default(0);
            }
            if (!Schema::hasColumn('company_subscriptions', 'profile_views_count')) {
                $table->integer('profile_views_count')->default(0);
            }
            if (!Schema::hasColumn('company_subscriptions', 'cv_downloads_count')) {
                $table->integer('cv_downloads_count')->default(0);
            }
            if (!Schema::hasColumn('company_subscriptions', 'downloaded_cv_ids')) {
                $table->json('downloaded_cv_ids')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('company_subscriptions', function (Blueprint $table) {
            // No-op for safety
        });
    }
};


