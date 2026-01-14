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
        Schema::create('nomod_payment_links', function (Blueprint $table) {
            $table->id();
            $table->string('link_id')->unique()->index();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('plan_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->unsignedBigInteger('subscription_plan_id')->nullable()->index();
            $table->string('reference_id')->nullable()->index();
            $table->string('status')->default('created');
            $table->timestamps();
            
            // Indexes for faster lookups
            $table->index(['company_id', 'plan_id']);
            $table->index(['user_id', 'subscription_plan_id']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nomod_payment_links');
    }
};
