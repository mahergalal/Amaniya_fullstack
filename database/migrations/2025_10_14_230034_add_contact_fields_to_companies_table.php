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
        Schema::table('companies', function (Blueprint $table) {
            // Contact and location fields
            $table->string('city')->nullable()->after('location');
            $table->string('country')->nullable()->after('city');
            $table->text('address')->nullable()->after('country');
            $table->string('postal_code')->nullable()->after('address');
            
            // Contact person information
            $table->string('contact_person_name')->nullable()->after('postal_code');
            $table->string('contact_person_designation')->nullable()->after('contact_person_name');
            $table->string('contact_phone')->nullable()->after('contact_person_designation');
            $table->string('contact_email')->nullable()->after('contact_phone');
            
            // Additional fields for better company profiling
            $table->string('website_url')->nullable()->after('contact_email');
            $table->string('company_type')->default('corporate')->after('website_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            // Drop the columns in reverse order
            $table->dropColumn([
                'company_type',
                'website_url',
                'contact_email',
                'contact_phone',
                'contact_person_designation',
                'contact_person_name',
                'postal_code',
                'address',
                'country',
                'city'
            ]);
        });
    }
};
