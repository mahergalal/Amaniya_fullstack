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
        Schema::table('users', function (Blueprint $table) {
            // Remove duplicate personal fields that exist in worker_profiles table
            $table->dropColumn([
                'first_name',
                'last_name', 
                'birth_date',
                'gender',
                'phone_number',
                'phone_country_code'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Re-add the personal fields if needed to rollback
            $table->string('first_name')->nullable()->after('name');
            $table->string('last_name')->nullable()->after('first_name');
            $table->date('birth_date')->nullable()->after('last_name');
            $table->string('gender')->nullable()->after('birth_date');
            $table->string('phone_number')->nullable()->after('gender');
            $table->string('phone_country_code', 5)->nullable()->after('phone_number');
        });
    }
};