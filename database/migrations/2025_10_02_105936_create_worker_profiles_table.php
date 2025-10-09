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
        Schema::create('worker_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('nationality')->nullable();
            $table->string('education')->nullable();
            $table->integer('experience')->nullable()->comment('Years of experience');
            $table->json('skills')->nullable()->comment('Array of skills');
            $table->json('interests')->nullable()->comment('Array of interests');
            $table->string('cv_path')->nullable()->comment('Path to CV file');
            $table->timestamps();
            
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('worker_profiles');
    }
};
