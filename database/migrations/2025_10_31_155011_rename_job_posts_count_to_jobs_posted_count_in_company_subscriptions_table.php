<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('company_subscriptions', 'job_posts_count') && 
            !Schema::hasColumn('company_subscriptions', 'jobs_posted_count')) {
            Schema::table('company_subscriptions', function (Blueprint $table) {
                $table->renameColumn('job_posts_count', 'jobs_posted_count');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('company_subscriptions', 'jobs_posted_count')) {
            Schema::table('company_subscriptions', function (Blueprint $table) {
                $table->renameColumn('jobs_posted_count', 'job_posts_count');
            });
        }
    }
};
