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
            $table->string('desired_work_type')->nullable()->after('desired_countries')->comment('Desired job type: full_time, part_time, contract, freelance, internship, remote');
            $table->string('expected_salary')->nullable()->after('desired_work_type')->comment('Expected salary range or amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('worker_profiles', function (Blueprint $table) {
            $table->dropColumn(['desired_work_type', 'expected_salary']);
        });
    }
};
