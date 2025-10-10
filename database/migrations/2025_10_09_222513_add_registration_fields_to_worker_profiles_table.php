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
            // Registration specific fields
            $table->string('highest_education')->nullable()->after('education')->comment('Basic, Masters, Doctorate');
            $table->string('course')->nullable()->after('highest_education')->comment('Course/Program name');
            $table->string('specialization')->nullable()->after('course')->comment('Specialization/Field of study');
            $table->string('institute_location')->nullable()->after('specialization')->comment('Institute/University location');
            $table->string('current_country')->nullable()->after('country_of_residence')->comment('Current country of residence');
            $table->json('keyskills')->nullable()->after('skills')->comment('Key skills array');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('worker_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'highest_education',
                'course',
                'specialization',
                'institute_location',
                'current_country',
                'keyskills'
            ]);
        });
    }
};