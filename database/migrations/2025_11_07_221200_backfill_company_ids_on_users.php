<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (
            !Schema::hasTable('companies') ||
            !Schema::hasTable('users') ||
            !Schema::hasColumn('users', 'company_id')
        ) {
            return;
        }

        $companies = DB::table('companies')
            ->select('id', 'user_id')
            ->whereNotNull('user_id')
            ->get();

        foreach ($companies as $company) {
            DB::table('users')
                ->where('id', $company->user_id)
                ->whereNull('company_id')
                ->update(['company_id' => $company->id]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (
            !Schema::hasTable('companies') ||
            !Schema::hasTable('users') ||
            !Schema::hasColumn('users', 'company_id')
        ) {
            return;
        }

        $companyUserIds = DB::table('companies')
            ->whereNotNull('user_id')
            ->pluck('user_id');

        if ($companyUserIds->isEmpty()) {
            return;
        }

        DB::table('users')
            ->whereIn('id', $companyUserIds)
            ->update(['company_id' => null]);
    }
};

