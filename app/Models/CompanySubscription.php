<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Domain\Entities\Company;

class CompanySubscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'company_subscription_plan_id',
        'starts_at',
        'expires_at',
        'status',
        'amount_paid',
        'payment_method',
        'transaction_id',
        'cancelled_at',
        'cancellation_reason',
        'jobs_posted_count',
        'profile_views_count',
        'cv_downloads_count',
        'downloaded_cv_ids',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'amount_paid' => 'decimal:2',
            'downloaded_cv_ids' => 'array',
            'jobs_posted_count' => 'integer',
            'profile_views_count' => 'integer',
            'cv_downloads_count' => 'integer',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function subscriptionPlan(): BelongsTo
    {
        return $this->belongsTo(CompanySubscriptionPlan::class, 'company_subscription_plan_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active')
                    ->where('expires_at', '>', now());
    }

    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<=', now());
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->expires_at > now();
    }

    public function isExpired(): bool
    {
        return $this->expires_at <= now();
    }

    public function canPostJob(): bool
    {
        if (!$this->isActive() || !$this->subscriptionPlan) {
            return false;
        }
        $limit = $this->subscriptionPlan->job_posts_limit ?? 0;
        // If limit is 0, it means unlimited
        return $limit == 0 || $this->jobs_posted_count < $limit;
    }

    public function canViewProfile(): bool
    {
        if (!$this->isActive() || !$this->subscriptionPlan) {
            return false;
        }
        $limit = $this->subscriptionPlan->profile_views_limit ?? 0;
        // If limit is 0, it means unlimited
        return $limit == 0 || $this->profile_views_count < $limit;
    }

    public function canDownloadCV(int $workerId): bool
    {
        if (!$this->isActive() || !$this->subscriptionPlan) {
            return false;
        }

        $downloadedCvs = $this->downloaded_cv_ids ?? [];
        $hasDownloaded = in_array($workerId, $downloadedCvs);
        
        $limit = $this->subscriptionPlan->cv_downloads_limit ?? 0;
        // If limit is 0, it means unlimited
        return !$hasDownloaded && ($limit == 0 || $this->cv_downloads_count < $limit);
    }

    public function incrementJobPosts(): void
    {
        $this->increment('jobs_posted_count');
    }

    public function incrementProfileViews(): void
    {
        $this->increment('profile_views_count');
    }

    public function addCvDownload(int $workerId): void
    {
        $downloadedCvs = $this->downloaded_cv_ids ?? [];
        if (!in_array($workerId, $downloadedCvs)) {
            $downloadedCvs[] = $workerId;
            $this->update([
                'downloaded_cv_ids' => $downloadedCvs,
                'cv_downloads_count' => count($downloadedCvs)
            ]);
        }
    }

    public function getRemainingJobPostsAttribute(): int
    {
        if (!$this->subscriptionPlan) {
            return 0;
        }
        return max(0, ($this->subscriptionPlan->job_posts_limit ?? 0) - $this->jobs_posted_count);
    }

    public function getRemainingProfileViewsAttribute(): int
    {
        if (!$this->subscriptionPlan) {
            return 0;
        }
        return max(0, ($this->subscriptionPlan->profile_views_limit ?? 0) - $this->profile_views_count);
    }

    public function getRemainingCvDownloadsAttribute(): int
    {
        if (!$this->subscriptionPlan) {
            return 0;
        }
        return max(0, ($this->subscriptionPlan->cv_downloads_limit ?? 0) - $this->cv_downloads_count);
    }
}