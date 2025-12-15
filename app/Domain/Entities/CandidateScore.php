<?php

namespace App\Domain\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\User;
use App\Domain\Entities\Job;
use App\Domain\Entities\Application;

/**
 * CandidateScore Entity
 * 
 * Represents an AI-generated score for a candidate's match with a job posting.
 */
class CandidateScore extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'candidate_scores';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'application_id',
        'job_id',
        'worker_id',
        'score',
        'breakdown',
        'summary',
        'strengths',
        'weaknesses',
        'recommendation',
        'cv_text',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'score' => 'integer',
        'breakdown' => 'array',
        'strengths' => 'array',
        'weaknesses' => 'array',
    ];

    /**
     * Get the job this score is for.
     */
    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    /**
     * Get the worker (candidate) this score is for.
     */
    public function worker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'worker_id');
    }

    /**
     * Get the application this score is associated with.
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    /**
     * Get the score level (Excellent, Good, Fair, Poor).
     */
    public function getScoreLevelAttribute(): string
    {
        return match (true) {
            $this->score >= 80 => 'Excellent',
            $this->score >= 60 => 'Good',
            $this->score >= 40 => 'Fair',
            default => 'Poor',
        };
    }

    /**
     * Check if candidate is recommended.
     */
    public function isRecommended(): bool
    {
        return $this->recommendation === 'RECOMMENDED';
    }
}

