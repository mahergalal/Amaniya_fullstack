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
            $table->boolean('show_to_companies')->default(true)->after('has_driver_license')
                ->comment('Whether the worker profile should be visible to companies when searching for candidates.');
            
            // Add index for faster filtering
            $table->index('show_to_companies');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('worker_profiles', function (Blueprint $table) {
            $table->dropIndex(['show_to_companies']);
            $table->dropColumn('show_to_companies');
        });
    }
};
