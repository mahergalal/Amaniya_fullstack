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
            $table->enum('profession_type', ['skilled', 'unskilled'])->nullable()->after('profession')
                ->comment('Classification of profession: skilled or unskilled. Determined by enum check or AI classification.');
            
            // Add index for faster filtering
            $table->index('profession_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('worker_profiles', function (Blueprint $table) {
            $table->dropIndex(['profession_type']);
            $table->dropColumn('profession_type');
        });
    }
};
