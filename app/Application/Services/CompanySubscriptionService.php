<?php

namespace App\Application\Services;

use App\Models\CompanySubscription;
use App\Models\CompanySubscriptionPlan;
use App\Models\Company;
use App\Domain\Entities\Application;
use App\Application\Interfaces\CompanySubscriptionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;

class CompanySubscriptionService
{
    public function __construct(
        private CompanySubscriptionRepositoryInterface $repository
    ) {}

    /**
     * Get all company subscriptions.
     */
    public function getAllSubscriptions(): Collection
    {
        return $this->repository->getAll();
    }

    /**
     * Get active subscriptions.
     */
    public function getActiveSubscriptions(): Collection
    {
        return $this->repository->getActive();
    }

    /**
     * Get subscriptions for a specific company.
     */
    public function getCompanySubscriptions(int $companyId): Collection
    {
        return $this->repository->getByCompany($companyId);
    }

    /**
     * Get active subscription for a company.
     */
    public function getCompanyActiveSubscription(int $companyId): ?CompanySubscription
    {
        return $this->repository->getActiveByCompany($companyId);
    }

    /**
     * Create a new subscription for a company.
     */
    public function createSubscription(int $companyId, int $planId, array $data = []): CompanySubscription
    {
        try {
            $plan = CompanySubscriptionPlan::findOrFail($planId);
            
            // Prepare default subscription data
            $subscriptionData = [
                'company_id' => $companyId,
                'company_subscription_plan_id' => $planId,
                'starts_at' => isset($data['starts_at']) && $data['starts_at'] ? $data['starts_at'] : now(),
                'expires_at' => isset($data['expires_at']) && $data['expires_at'] ? $data['expires_at'] : now()->addMonth(),
                'status' => isset($data['status']) && $data['status'] ? $data['status'] : 'active',
                'amount_paid' => isset($data['amount_paid']) && $data['amount_paid'] !== null && $data['amount_paid'] !== '' ? $data['amount_paid'] : $plan->price,
                'jobs_posted_count' => 0,
                'profile_views_count' => 0,
                'cv_downloads_count' => 0,
                'downloaded_cv_ids' => []
            ];
            
            // Add optional fields if provided and not null/empty
            $optionalFields = ['payment_method', 'transaction_id', 'cancellation_reason'];
            foreach ($optionalFields as $field) {
                if (isset($data[$field]) && $data[$field] !== null && $data[$field] !== '') {
                    $subscriptionData[$field] = $data[$field];
                }
            }

            return $this->repository->create($subscriptionData);
        } catch (\Exception $e) {
            \Log::error('Error in createSubscription', [
                'company_id' => $companyId,
                'plan_id' => $planId,
                'data' => $data,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Update a subscription.
     */
    public function updateSubscription(int $id, array $data): ?CompanySubscription
    {
        return $this->repository->update($id, $data);
    }

    /**
     * Cancel a subscription.
     */
    public function cancelSubscription(int $id, string $reason = null): ?CompanySubscription
    {
        $subscription = $this->repository->findById($id);
        if (!$subscription) {
            return null;
        }

        $subscription->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => $reason
        ]);

        return $subscription;
    }

    /**
     * Renew a subscription.
     */
    public function renewSubscription(int $id): ?CompanySubscription
    {
        $subscription = $this->repository->findById($id);
        if (!$subscription) {
            return null;
        }

        $companyId = $subscription->company_id;
        
        // Clear all cache entries for viewed profiles for this company
        // This allows profiles to be counted again after renewal
        $this->clearCompanyViewCache($companyId);

        $subscription->update([
            'starts_at' => now(),
            'expires_at' => now()->addMonth(),
            'status' => 'active',
            'cancelled_at' => null,
            'cancellation_reason' => null,
            'jobs_posted_count' => 0,
            'profile_views_count' => 0,
            'cv_downloads_count' => 0,
            'downloaded_cv_ids' => []
        ]);

        // Refresh the subscription to ensure updated data is available
        $subscription->refresh();
        $subscription->load('subscriptionPlan');

        \Log::info('Subscription renewed', [
            'subscription_id' => $id,
            'company_id' => $companyId,
            'counters_reset' => true,
            'profile_views_count' => $subscription->profile_views_count,
            'jobs_posted_count' => $subscription->jobs_posted_count
        ]);

        return $subscription;
    }
    
    /**
     * Clear all view cache entries for a company.
     * This allows profiles to be counted again after subscription renewal.
     */
    private function clearCompanyViewCache(int $companyId): void
    {
        try {
            $cache = \Cache::getStore();
            
            // Try Redis-based cache first (most common in production)
            if (method_exists($cache, 'getRedis')) {
                try {
                    $redis = $cache->getRedis();
                    $pattern = "laravel_cache:company_{$companyId}_viewed_profile_*";
                    $keys = $redis->keys($pattern);
                    if (!empty($keys)) {
                        $redis->del($keys);
                        \Log::info('Cleared view cache for company (Redis)', [
                            'company_id' => $companyId,
                            'keys_cleared' => count($keys)
                        ]);
                        return;
                    }
                } catch (\Exception $e) {
                    // Fall through to other methods
                }
            }
            
            // Try file-based cache by clearing specific pattern
            // Since we can't easily list all keys, we'll track them in a separate cache key
            $trackingKey = "company_{$companyId}_viewed_profiles_list";
            $viewedProfiles = \Cache::get($trackingKey, []);
            
            if (!empty($viewedProfiles)) {
                foreach ($viewedProfiles as $profileId) {
                    $cacheKey = "company_{$companyId}_viewed_profile_{$profileId}";
                    \Cache::forget($cacheKey);
                }
                \Cache::forget($trackingKey);
                \Log::info('Cleared view cache for company (tracked)', [
                    'company_id' => $companyId,
                    'profiles_cleared' => count($viewedProfiles)
                ]);
            }
        } catch (\Exception $e) {
            \Log::warning('Could not clear view cache for company', [
                'company_id' => $companyId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Check if company can post a job.
     */
    public function canCompanyPostJob(int $companyId): bool
    {
        // Check system setting first - if subscription is not required, allow posting
        $requiresSubscription = \App\Models\SystemSetting::companyJobPostingRequiresSubscription();
        
        if (!$requiresSubscription) {
            return true; // All companies can post without subscription
        }

        // If subscription is required, check if company has active subscription
        $subscription = $this->getCompanyActiveSubscription($companyId);
        return $subscription ? $subscription->canPostJob() : false;
    }

    /**
     * Check if company can view a profile.
     */
    public function canCompanyViewProfile(int $companyId): bool
    {
        $subscription = $this->getCompanyActiveSubscription($companyId);
        return $subscription ? $subscription->canViewProfile() : false;
    }

    /**
     * Check if company can view a specific worker profile.
     * This checks both subscription and plan type (applied_only vs all_workers).
     * 
     * @param int $companyId
     * @param int $workerId
     * @return bool
     */
    public function canCompanyViewWorkerProfile(int $companyId, int $workerId, ?int $jobId = null): bool
    {
        try {
            $subscription = $this->getCompanyActiveSubscription($companyId);
            
            // No subscription = no access
            if (!$subscription) {
                \Log::info('No active subscription found for company', [
                    'company_id' => $companyId, 
                    'worker_id' => $workerId
                ]);
                return false;
            }

            // Ensure subscriptionPlan is loaded
            if (!$subscription->relationLoaded('subscriptionPlan')) {
                $subscription->load('subscriptionPlan');
            }

            $plan = $subscription->subscriptionPlan;
            if (!$plan) {
                \Log::warning('Subscription plan not found', [
                    'company_id' => $companyId,
                    'subscription_id' => $subscription->id,
                    'plan_id' => $subscription->company_subscription_plan_id
                ]);
                return false;
            }

            // Check if subscription allows viewing profiles (limit check)
            if (!$subscription->canViewProfile()) {
                \Log::info('Profile view limit reached or subscription not active', [
                    'company_id' => $companyId,
                    'worker_id' => $workerId,
                    'current_views' => $subscription->profile_views_count,
                    'limit' => $plan->profile_views_limit,
                    'is_active' => $subscription->isActive(),
                    'status' => $subscription->status,
                    'expires_at' => $subscription->expires_at
                ]);
                return false;
            }

            $profileViewingType = $plan->profile_viewing_type ?? 'applied_only';

            // If plan allows viewing all workers, allow access
            if ($profileViewingType === 'all_workers') {
                \Log::info('Access granted - all_workers plan', [
                    'company_id' => $companyId,
                    'worker_id' => $workerId,
                    'plan_id' => $plan->id,
                    'plan_name' => $plan->name
                ]);
                return true;
            }

            // For 'applied_only' plans, check if worker applied to any of company's jobs
            if ($profileViewingType === 'applied_only') {
                $query = Application::whereHas('job', function ($query) use ($companyId) {
                    $query->where('company_id', $companyId);
                })
                ->where('worker_id', $workerId);
                
                // If jobId is provided, also check if worker applied to that specific job
                if ($jobId) {
                    $query->orWhere(function($q) use ($jobId, $workerId) {
                        $q->where('job_id', $jobId)
                          ->where('worker_id', $workerId);
                    });
                }
                
                $hasApplied = $query->exists();
                
                // Detailed logging with actual applications found
                $applications = Application::whereHas('job', function ($query) use ($companyId) {
                    $query->where('company_id', $companyId);
                })
                ->where('worker_id', $workerId)
                ->with('job')
                ->get(['id', 'job_id', 'worker_id'])
                ->map(function($app) {
                    return [
                        'app_id' => $app->id,
                        'job_id' => $app->job_id,
                        'job_company_id' => $app->job->company_id ?? null,
                        'worker_id' => $app->worker_id
                    ];
                });

                \Log::info('Applied_only plan check', [
                    'company_id' => $companyId,
                    'worker_id' => $workerId,
                    'job_id' => $jobId,
                    'has_applied' => $hasApplied,
                    'applications_found' => $applications->toArray(),
                    'count' => $applications->count()
                ]);

                return $hasApplied;
            }

            return false;
        } catch (\Exception $e) {
            \Log::error('Error checking company view worker profile permission', [
                'company_id' => $companyId,
                'worker_id' => $workerId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return false;
        }
    }

    /**
     * Check if company can view job applications.
     * 
     * @param int $companyId
     * @return bool
     */
    public function canCompanyViewApplications(int $companyId): bool
    {
        $subscription = $this->getCompanyActiveSubscription($companyId);
        return $subscription ? true : false; // Any active subscription allows viewing applications
    }

    /**
     * Check if company can contact worker via WhatsApp.
     * 
     * @param int $companyId
     * @param int $workerId
     * @return bool
     */
    public function canCompanyContactWorker(int $companyId, int $workerId): bool
    {
        // Same rules as viewing profile
        return $this->canCompanyViewWorkerProfile($companyId, $workerId);
    }

    /**
     * Check if company can download a CV.
     */
    public function canCompanyDownloadCV(int $companyId, int $workerId): bool
    {
        $subscription = $this->getCompanyActiveSubscription($companyId);
        return $subscription ? $subscription->canDownloadCV($workerId) : false;
    }

    /**
     * Record job post.
     */
    public function recordJobPost(int $companyId): bool
    {
        $subscription = $this->getCompanyActiveSubscription($companyId);
        if (!$subscription || !$subscription->canPostJob()) {
            return false;
        }

        $subscription->incrementJobPosts();
        return true;
    }

    /**
     * Record profile view.
     * Only increments count once per company-profile pair.
     * 
     * @param int $companyId The company ID
     * @param int|null $profileId The profile ID (optional for backward compatibility)
     * @return bool
     */
    public function recordProfileView(int $companyId, ?int $profileId = null): bool
    {
        $subscription = $this->getCompanyActiveSubscription($companyId);
        if (!$subscription) {
            \Log::warning('No active subscription found for company', [
                'company_id' => $companyId,
                'profile_id' => $profileId
            ]);
            return false;
        }
        
        if (!$subscription->canViewProfile()) {
            \Log::warning('Company cannot view profile - limit reached', [
                'company_id' => $companyId,
                'profile_id' => $profileId,
                'current_views' => $subscription->profile_views_count,
                'limit' => $subscription->subscriptionPlan->profile_views_limit ?? 0
            ]);
            return false;
        }

        // If profile ID is provided, check if already viewed
        if ($profileId !== null) {
            // Check database first for unique company-profile view
            $existingView = \App\Models\ProfileView::where('worker_profile_id', $profileId)
                ->where('company_id', $companyId)
                ->first();
            
            if ($existingView) {
                // Already viewed by this company, don't increment count
                \Log::info('Profile already viewed by company (database check)', [
                    'company_id' => $companyId,
                    'profile_id' => $profileId
                ]);
                return true;
            }
            
            // Check cache as well (for backward compatibility)
            $cacheKey = "company_{$companyId}_viewed_profile_{$profileId}";
            
            // If subscription was recently renewed (within last 24 hours), clear old cache entries
            // This handles cases where subscription was renewed before cache clearing was implemented
            $recentlyRenewed = $subscription->starts_at && $subscription->starts_at->isAfter(now()->subDay());
            
            if (\Cache::has($cacheKey)) {
                // If subscription was recently renewed, ignore old cache and allow new view
                if ($recentlyRenewed && $subscription->profile_views_count === 0) {
                    \Log::info('Ignoring old cache entry after renewal', [
                        'company_id' => $companyId,
                        'profile_id' => $profileId,
                        'subscription_starts_at' => $subscription->starts_at
                    ]);
                    \Cache::forget($cacheKey);
                } else {
                    // Already viewed, don't increment count
                    \Log::info('Profile already viewed by company (cache check)', [
                        'company_id' => $companyId,
                        'profile_id' => $profileId
                    ]);
                    return true;
                }
            }

            // Store in database (unique constraint ensures one view per company-profile)
            try {
                \App\Models\ProfileView::create([
                    'worker_profile_id' => $profileId,
                    'company_id' => $companyId,
                    'viewed_by_user_id' => auth()->id(),
                    'viewed_at' => now(),
                ]);
            } catch (\Illuminate\Database\QueryException $e) {
                // Unique constraint violation means already viewed, which is fine
                if ($e->getCode() === '23000') {
                    \Log::info('Profile view already exists in database', [
                        'company_id' => $companyId,
                        'profile_id' => $profileId
                    ]);
                    return true;
                }
                throw $e;
            }

            // Mark as viewed in cache for backward compatibility
            \Cache::put($cacheKey, true, now()->addYear());
            
            // Track this profile ID for cache clearing on renewal
            $trackingKey = "company_{$companyId}_viewed_profiles_list";
            $viewedProfiles = \Cache::get($trackingKey, []);
            if (!in_array($profileId, $viewedProfiles)) {
                $viewedProfiles[] = $profileId;
                \Cache::put($trackingKey, $viewedProfiles, now()->addYear());
            }
        }

        // Get current count before increment
        $oldCount = $subscription->profile_views_count;
        
        // Increment the profile views count
        $subscription->incrementProfileViews();
        
        // Refresh the subscription to ensure updated data is available
        $subscription->refresh();
        
        \Log::info('Profile view recorded successfully', [
            'company_id' => $companyId,
            'profile_id' => $profileId,
            'subscription_id' => $subscription->id,
            'old_count' => $oldCount,
            'new_count' => $subscription->profile_views_count,
            'limit' => $subscription->subscriptionPlan->profile_views_limit ?? 0
        ]);
        
        return true;
    }

    /**
     * Record CV download.
     */
    public function recordCvDownload(int $companyId, int $workerId): bool
    {
        $subscription = $this->getCompanyActiveSubscription($companyId);
        if (!$subscription || !$subscription->canDownloadCV($workerId)) {
            return false;
        }

        $subscription->addCvDownload($workerId);
        return true;
    }

    /**
     * Get subscription statistics.
     */
    public function getSubscriptionStats(): array
    {
        $total = $this->repository->count();
        $active = $this->repository->countActive();
        $expired = $this->repository->countExpired();
        $cancelled = $this->repository->countCancelled();

        return [
            'total' => $total,
            'active' => $active,
            'expired' => $expired,
            'cancelled' => $cancelled
        ];
    }

    /**
     * Get paginated subscriptions.
     */
    public function getPaginatedSubscriptions(int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->paginate($perPage);
    }

    /**
     * Get subscriptions expiring soon.
     */
    public function getExpiringSoon(int $days = 7): Collection
    {
        return $this->repository->getExpiringSoon($days);
    }

    /**
     * Get subscription usage statistics for a company.
     */
    public function getCompanyUsageStats(int $companyId): array
    {
        $subscription = $this->getCompanyActiveSubscription($companyId);
        if (!$subscription) {
            return [
                'has_subscription' => false,
                'plan_name' => null,
                'usage' => null
            ];
        }

        $plan = $subscription->subscriptionPlan;

        return [
            'has_subscription' => true,
            'plan_name' => $plan->name,
            'plan_slug' => $plan->slug,
            'expires_at' => $subscription->expires_at,
            'usage' => [
                'jobs_posted' => $subscription->jobs_posted_count,
                'jobs_limit' => $plan->job_posts_limit,
                'jobs_remaining' => $subscription->remaining_job_posts,
                'profile_views' => $subscription->profile_views_count,
                'profile_views_limit' => $plan->profile_views_limit,
                'profile_views_remaining' => $subscription->remaining_profile_views,
                'cv_downloads' => $subscription->cv_downloads_count,
                'cv_downloads_limit' => $plan->cv_downloads_limit,
                'cv_downloads_remaining' => $subscription->remaining_cv_downloads
            ]
        ];
    }
}
