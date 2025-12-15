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
        Schema::create('candidate_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->nullable()->constrained('applications')->onDelete('cascade');
            $table->foreignId('job_id')->constrained('jobs')->onDelete('cascade');
            $table->foreignId('worker_id')->constrained('users')->onDelete('cascade');
            $table->integer('score')->default(0)->comment('Overall score from 0-100');
            $table->json('breakdown')->default('{}')->comment('Detailed score breakdown');
            $table->text('summary')->nullable()->comment('AI-generated summary');
            $table->json('strengths')->nullable()->comment('Array of candidate strengths');
            $table->json('weaknesses')->nullable()->comment('Array of candidate weaknesses');
            $table->enum('recommendation', ['RECOMMENDED', 'CONSIDER', 'NOT_RECOMMENDED'])->nullable();
            $table->text('cv_text')->nullable()->comment('Extracted CV text for analysis');
            $table->timestamps();
            
            $table->unique('application_id');
            $table->index('job_id');
            $table->index('worker_id');
            $table->index('score');
            $table->index('recommendation');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('candidate_scores');
    }
};
