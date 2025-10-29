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
        if ($user && $user->role === 'super_admin') {
            return $next($request);
        }

        // Check if user has a company
        if (!$user || !$user->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'You must be associated with a company to access this feature.',
                'error_code' => 'NO_COMPANY'
            ], 403);
        }

        // Check if company has active subscription
        $activeSubscription = $this->subscriptionService->getCompanyActiveSubscription($user->company_id);
        
        if (!$activeSubscription) {
            return response()->json([
                'success' => false,
                'message' => 'You need an active subscription to access this feature.',
                'error_code' => 'SUBSCRIPTION_REQUIRED',
                'upgrade_url' => '/company/subscription'
            ], 403);
        }

        // Check specific feature permissions if provided
        if ($feature) {
            // Infer worker id from request (supports both query/body and route params)
            $inferredWorkerId = $request->input('worker_id')
                ?? $request->route('worker_id')
                ?? $request->route('id');

            $hasPermission = match($feature) {
                'post_job' => $this->subscriptionService->canCompanyPostJob($user->company_id),
                'view_profile' => $this->subscriptionService->canCompanyViewProfile($user->company_id),
                'download_cv' => $inferredWorkerId
                    ? $this->subscriptionService->canCompanyDownloadCV($user->company_id, (int) $inferredWorkerId)
                    : false,
                default => true
            };

            if (!$hasPermission) {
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
            'company_id' => $user->company_id
        ]);

        return $next($request);
    }
}
