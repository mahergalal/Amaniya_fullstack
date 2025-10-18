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
            // Add indexes for better search performance
            $table->index('nationality');
            $table->index('experience');
            $table->index('country_of_residence');
            $table->index('profession');
            $table->index('created_at');
            $table->index('updated_at');
            
            // Add composite index for common search combinations
            $table->index(['nationality', 'experience']);
            $table->index(['country_of_residence', 'experience']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('worker_profiles', function (Blueprint $table) {
            // Drop indexes
            $table->dropIndex(['nationality']);
            $table->dropIndex(['experience']);
            $table->dropIndex(['country_of_residence']);
            $table->dropIndex(['profession']);
            $table->dropIndex(['created_at']);
            $table->dropIndex(['updated_at']);
            $table->dropIndex(['nationality', 'experience']);
            $table->dropIndex(['country_of_residence', 'experience']);
        });
    }
};