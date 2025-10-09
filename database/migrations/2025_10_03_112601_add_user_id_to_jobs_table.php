<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Check if user_id column already exists
        if (!Schema::hasColumn('jobs', 'user_id')) {
            Schema::table('jobs', function (Blueprint $table) {
                // Add the column as nullable first
                $table->unsignedBigInteger('user_id')->after('company_id')->nullable();
                $table->index('user_id');
            });
        }

        // Update existing jobs to set user_id from their company's user_id
        DB::statement('
            UPDATE jobs 
            SET user_id = (
                SELECT companies.user_id 
                FROM companies 
                WHERE companies.id = jobs.company_id
            )
            WHERE user_id IS NULL
        ');

        // For now, just make the column not nullable without the foreign key constraint
        // We can add the foreign key constraint in a separate migration if needed
        Schema::table('jobs', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropIndex(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};
