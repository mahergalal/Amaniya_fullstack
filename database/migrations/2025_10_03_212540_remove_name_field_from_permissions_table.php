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
        Schema::table('permissions', function (Blueprint $table) {
            // First drop the unique constraint that includes the name field
            $table->dropUnique(['name', 'guard_name']);
            
            // Drop the name field since we're using resource:action structure
            $table->dropColumn('name');
            
            // Make resource and action required (not nullable)
            $table->string('resource')->nullable(false)->change();
            $table->string('action')->nullable(false)->change();
            
            // Add unique constraint on resource + action combination
            $table->unique(['resource', 'action', 'guard_name'], 'permissions_resource_action_guard_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            // Drop the unique constraint
            $table->dropUnique('permissions_resource_action_guard_unique');
            
            // Add back the name field
            $table->string('name')->after('id');
            
            // Make resource and action nullable again
            $table->string('resource')->nullable()->change();
            $table->string('action')->nullable()->change();
        });
    }
};
