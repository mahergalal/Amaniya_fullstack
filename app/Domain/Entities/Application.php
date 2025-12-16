<?php

namespace App\Domain\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use App\Models\User;
use App\Enums\ApplicationStatus;

/**
 * Application Entity
 * 
 * Represents a job application submitted by a worker to a specific job.
 * This follows Domain-Driven Design principles by encapsulating application business logic.
 */
class Application extends Model
{
    use HasFactory;

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return \Database\Factories\ApplicationFactory::new();
    }

    /**
     * The table associated with the model.
     */
    protected $table = 'applications';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'job_id',
        'worker_id',
        'status',
        'cover_letter',
        'match_score',
        'match_score_calculated_at',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'status' => ApplicationStatus::class,
        'match_score' => 'array',
        'match_score_calculated_at' => 'datetime',
    ];

    /**
     * Set the status attribute.
     */
    public function setStatusAttribute($value)
    {
        if (is_string($value)) {
            $this->attributes['status'] = $value;
        } elseif ($value instanceof ApplicationStatus) {
            $this->attributes['status'] = $value->value;
        } else {
            $this->attributes['status'] = $value;
        }
    }

    /**
     * Get the job this application is for.
     */
    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    /**
     * Get the worker who submitted this application.
     */
    public function worker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'worker_id');
    }

    /**
     * Get the worker's profile.
     */
    public function workerProfile(): BelongsTo
    {
        return $this->belongsTo(WorkerProfile::class, 'worker_id', 'user_id');
    }

    /**
     * Scope a query to only include applications with specific status.
     */
    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Scope a query to only include pending applications.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', ApplicationStatus::APPLIED->value);
    }

    /**
     * Scope a query to only include applications under review.
     */
    public function scopeUnderReview(Builder $query): Builder
    {
        return $query->where('status', ApplicationStatus::UNDER_REVIEW->value);
    }

    /**
     * Scope a query to only include accepted applications.
     */
    public function scopeAccepted(Builder $query): Builder
    {
        return $query->where('status', ApplicationStatus::ACCEPTED->value);
    }

    /**
     * Scope a query to only include rejected applications.
     */
    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', ApplicationStatus::REJECTED->value);
    }

    /**
     * Update the application status.
     */
    public function updateStatus(ApplicationStatus $status): bool
    {
        $this->status = $status;
        return $this->save();
    }

    /**
     * Check if the application is pending.
     */
    public function isPending(): bool
    {
        return $this->status === ApplicationStatus::APPLIED;
    }

    /**
     * Check if the application is under review.
     */
    public function isUnderReview(): bool
    {
        return $this->status === ApplicationStatus::UNDER_REVIEW;
    }

    /**
     * Check if the application is accepted.
     */
    public function isAccepted(): bool
    {
        return $this->status === ApplicationStatus::ACCEPTED;
    }

    /**
     * Check if the application is rejected.
     */
    public function isRejected(): bool
    {
        return $this->status === ApplicationStatus::REJECTED;
    }

    /**
     * Get the formatted status for display.
     */
    public function getFormattedStatusAttribute(): string
    {
        // If status is an enum, use its display name method
        if ($this->status instanceof ApplicationStatus) {
            return $this->status->getDisplayName();
        }
        
        // Fallback for string values
        return match ($this->status) {
            'applied' => 'Applied',
            'under_review' => 'Under Review',
            'accepted' => 'Accepted',
            'rejected' => 'Rejected',
            default => ucfirst(str_replace('_', ' ', $this->status))
        };
    }

    /**
     * Get the status color for UI display.
     */
    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'applied' => 'blue',
            'under_review' => 'yellow',
            'accepted' => 'green',
            'rejected' => 'red',
            default => 'gray'
        };
    }
}
