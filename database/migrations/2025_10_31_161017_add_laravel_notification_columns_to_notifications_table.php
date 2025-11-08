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
        // Convert the primary key to UUID if the table was previously using increments
        if (Schema::hasColumn('notifications', 'id') &&
            Schema::getColumnType('notifications', 'id') !== 'uuid') {
            Schema::table('notifications', function (Blueprint $table) {
                $table->uuid('id')->change();
            });
        }

        Schema::table('notifications', function (Blueprint $table) {
            if (!Schema::hasColumn('notifications', 'type')) {
                $table->string('type');
            }

            if (!Schema::hasColumn('notifications', 'notifiable_id') ||
                !Schema::hasColumn('notifications', 'notifiable_type')) {
                $table->morphs('notifiable');
            }

            if (!Schema::hasColumn('notifications', 'data')) {
                $table->text('data');
            }

            if (!Schema::hasColumn('notifications', 'read_at')) {
                $table->timestamp('read_at')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            if (Schema::hasColumn('notifications', 'notifiable_id')) {
                $table->dropColumn('notifiable_id');
            }

            if (Schema::hasColumn('notifications', 'notifiable_type')) {
                $table->dropColumn('notifiable_type');
            }

            if (Schema::hasColumn('notifications', 'type')) {
                $table->dropColumn('type');
            }

            if (Schema::hasColumn('notifications', 'data')) {
                $table->dropColumn('data');
            }
        });

        if (Schema::hasColumn('notifications', 'id') &&
            Schema::getColumnType('notifications', 'id') === 'uuid') {
            Schema::table('notifications', function (Blueprint $table) {
                $table->bigIncrements('id')->change();
            });
        }
    }
};
