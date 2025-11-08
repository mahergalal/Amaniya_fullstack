<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::rename('notifications', 'user_notifications');

        try {
            DB::statement('ALTER INDEX IF EXISTS notifications_notifiable_type_notifiable_id_index RENAME TO user_notifications_notifiable_type_notifiable_id_index');
        } catch (\Throwable $exception) {
            // Index might not exist or database may not support the statement; safely ignore.
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::rename('user_notifications', 'notifications');

        try {
            DB::statement('ALTER INDEX IF EXISTS user_notifications_notifiable_type_notifiable_id_index RENAME TO notifications_notifiable_type_notifiable_id_index');
        } catch (\Throwable $exception) {
            // Index might not exist or database may not support the statement; safely ignore.
        }
    }
};
