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
            // Personal Information Fields
            $table->string('first_name')->nullable()->after('user_id');
            $table->string('last_name')->nullable()->after('first_name');
            $table->date('birth_date')->nullable()->after('last_name');
            $table->string('country_of_residence')->nullable()->after('birth_date');
            $table->string('gender')->nullable()->after('country_of_residence');
            $table->string('phone_number')->nullable()->after('gender');
            $table->string('phone_country_code', 5)->nullable()->after('phone_number');
            
            // Education Fields (JSON array for multiple education records)
            $table->json('education_records')->nullable()->after('phone_country_code');
            
            // Work Experience Fields (JSON for multiple experiences)
            $table->json('work_experiences')->nullable()->after('education_records');
            
            // Job Preferences
            $table->string('desired_professional_level')->nullable()->after('work_experiences');
            $table->json('desired_job_titles')->nullable()->after('desired_professional_level');
            $table->json('desired_countries')->nullable()->after('desired_job_titles');
            
            // Additional profile fields
            $table->text('bio')->nullable()->after('desired_countries');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('worker_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'first_name',
                'last_name',
                'birth_date',
                'country_of_residence',
                'gender',
                'phone_number',
                'phone_country_code',
                'education_records',
                'work_experiences',
                'desired_professional_level',
                'desired_job_titles',
                'desired_countries',
                'bio'
            ]);
        });
    }
};
