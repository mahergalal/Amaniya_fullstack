<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Application\Services\CompanySubscriptionService;
use App\Models\User;

class CheckCompanySubscription
{
    protected $subscriptionService;

    public function __construct(CompanySubscriptionService $subscriptionService)
    {
        $this->subscriptionService = $subscriptionService;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $feature = null): Response
    {
        $user = auth()->user();
        
        // Allow super admins to bypass subscription checks
        if ($user && ($user->isSuperAdmin() || $user->role === 'super_admin')) {
            return $next($request);
        }

        // Get company_id - check multiple sources for company admin users
        $companyId = null;
        if ($user && ($user->isCompanyAdmin() || $user->isHRCompany())) {
            // For company admins, prioritize checking if they own a company
            // (company.user_id = user.id) over the company_id field which might be wrong
            if ($user->isCompanyAdmin()) {
                // Check if user owns a company (company.user_id = user.id)
                $ownedCompany = \App\Domain\Entities\Company::where('user_id', $user->id)->first();
                if ($ownedCompany) {
                    $companyId = $ownedCompany->id;
                } else {
                    // Fallback: check the company relationship
                    $company = $user->company;
                    if ($company) {
                        $companyId = $company->id;
                    } else {
                        // Last resort: use company_id from user (might be wrong)
                        $companyId = $user->company_id;
                    }
                }
            } else {
                // For HR users, use company_id directly (they belong to a company)
                $companyId = $user->company_id;
            }
        } elseif ($user) {
            // For other users, try direct company_id
            $companyId = $user->company_id;
        }
        
        // Check if user has a company
        if (!$user || !$companyId) {
            // If not a company user, allow access (might be a worker viewing their own profile)
            // Only block if it's a company user without a company
            if ($user && ($user->isCompanyAdmin() || $user->isHRCompany())) {
                return response()->json([
                    'success' => false,
                    'message' => 'You must be associated with a company to access this feature.',
                    'error_code' => 'NO_COMPANY'
                ], 403);
            }
            // For non-company users, allow through (they might be viewing their own profile)
            return $next($request);
        }

        // Check if company has active subscription (only if required by system setting)
        // For post_job feature, we'll check this in the feature-specific check below
        // For other features, we still require subscription
        $activeSubscription = null;
        
        if ($feature !== 'post_job') {
            $activeSubscription = $this->subscriptionService->getCompanyActiveSubscription($companyId);
            
            if (!$activeSubscription) {
                return response()->json([
                    'success' => false,
                    'message' => 'You need an active subscription to access this feature.',
                    'error_code' => 'SUBSCRIPTION_REQUIRED',
                    'upgrade_url' => '/company/subscription'
                ], 403);
            }
        } else {
            // For post_job, check system setting
            $requiresSubscription = \App\Models\SystemSetting::companyJobPostingRequiresSubscription();
            if ($requiresSubscription) {
                $activeSubscription = $this->subscriptionService->getCompanyActiveSubscription($companyId);
                
                if (!$activeSubscription) {
                    return response()->json([
                        'success' => false,
                        'message' => 'You need an active subscription to post jobs.',
                        'error_code' => 'SUBSCRIPTION_REQUIRED',
                        'upgrade_url' => '/company/subscription'
                    ], 403);
                }
            }
        }

        // Check specific feature permissions if provided
        if ($feature) {
            // Infer worker id from request (supports both query/body and route params)
            $inferredWorkerId = $request->input('worker_id')
                ?? $request->route('worker_id')
                ?? $request->route('id');

            $hasPermission = match($feature) {
                'post_job' => $this->subscriptionService->canCompanyPostJob($companyId),
                'view_profile' => $this->subscriptionService->canCompanyViewProfile($companyId),
                'download_cv' => $inferredWorkerId
                    ? $this->subscriptionService->canCompanyDownloadCV($companyId, (int) $inferredWorkerId)
                    : false,
                default => true
            };

            if (!$hasPermission) {
                // For post_job, check if subscription is required
                if ($feature === 'post_job') {
                    $requiresSubscription = \App\Models\SystemSetting::companyJobPostingRequiresSubscription();
                    if (!$requiresSubscription) {
                        // Subscription not required, allow posting
                        return $next($request);
                    }
                }
                
                return response()->json([
                    'success' => false,
                    'message' => 'You have reached the limit for this feature. Please upgrade your subscription.',
                    'error_code' => 'FEATURE_LIMIT_REACHED',
                    'upgrade_url' => '/company/subscription'
                ], 403);
            }
        }

        // Add subscription info to request for use in controllers
        $request->merge([
            'active_subscription' => $activeSubscription,
            'company_id' => $companyId
        ]);

        return $next($request);
    }
}
