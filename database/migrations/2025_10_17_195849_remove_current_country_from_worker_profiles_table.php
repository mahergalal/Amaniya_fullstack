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
        Schema::table('worker_profiles', function (Blueprint $table) {
            // Remove the duplicate current_country column
            $table->dropColumn('current_country');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('worker_profiles', function (Blueprint $table) {
            // Re-add the current_country column if needed to rollback
            $table->string('current_country')->nullable()->after('country_of_residence')->comment('Current country of residence');
        });
    }
};