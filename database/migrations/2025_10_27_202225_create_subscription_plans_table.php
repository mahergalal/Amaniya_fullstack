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
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Gold, Platinum
            $table->string('slug')->unique(); // gold, platinum
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2); // Price in USD
            $table->integer('duration_months'); // Duration in months
            $table->integer('priority_order')->default(0); // Display order (higher = first)
            $table->boolean('is_active')->default(true);
            $table->json('features')->nullable(); // JSON array of features
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};
