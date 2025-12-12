<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Application\Services\CompanySubscriptionService;
use App\Http\Requests\CompanySubscriptionRequest;
use App\Http\Resources\CompanySubscriptionResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CompanySubscriptionController extends Controller
{
    public function __construct(
        private CompanySubscriptionService $subscriptionService
    ) {}

    /**
     * Display a listing of company subscriptions.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        try {
            $perPage = $request->get('per_page', 15);
            $subscriptions = $this->subscriptionService->getPaginatedSubscriptions($perPage);
            
            return CompanySubscriptionResource::collection($subscriptions);
        } catch (\Exception $e) {
            \Log::error('Error loading company subscriptions', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Display active subscriptions.
     */
    public function active(): AnonymousResourceCollection
    {
        $subscriptions = $this->subscriptionService->getActiveSubscriptions();
        return CompanySubscriptionResource::collection($subscriptions);
    }

    /**
     * Get subscriptions for a specific company.
     */
    public function companySubscriptions(int $companyId): AnonymousResourceCollection
    {
        $subscriptions = $this->subscriptionService->getCompanySubscriptions($companyId);
        return CompanySubscriptionResource::collection($subscriptions);
    }

    /**
     * Get active subscription for a company.
     */
    public function companyActiveSubscription(int $companyId): JsonResponse
    {
        $subscription = $this->subscriptionService->getCompanyActiveSubscription($companyId);
        
        if (!$subscription) {
            return response()->json([
                'success' => false,
                'message' => 'No active subscription found for this company'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new CompanySubscriptionResource($subscription)
        ]);
    }

    /**
     * Store a newly created subscription.
     */
    public function store(CompanySubscriptionRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            
            $subscription = $this->subscriptionService->createSubscription(
                $data['company_id'],
                $data['company_subscription_plan_id'],
                $data
            );
            
            // Load relationships for the resource
            $subscription->load(['company', 'subscriptionPlan']);
            
            return response()->json([
                'success' => true,
                'message' => 'Subscription created successfully',
                'data' => new CompanySubscriptionResource($subscription)
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Error creating company subscription', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'data' => $request->all()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to create subscription: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified subscription.
     */
    public function show(int $id): JsonResponse
    {
        $subscription = $this->subscriptionService->getSubscriptionById($id);
        
        if (!$subscription) {
            return response()->json([
                'success' => false,
                'message' => 'Subscription not found'
            ], 404);
        }

        // Ensure relationships are loaded
        if (!$subscription->relationLoaded('subscriptionPlan')) {
            $subscription->load('subscriptionPlan');
        }
        if (!$subscription->relationLoaded('company')) {
            $subscription->load('company');
        }

        return response()->json([
            'success' => true,
            'data' => new CompanySubscriptionResource($subscription)
        ]);
    }

    /**
     * Update the specified subscription.
     */
    public function update(CompanySubscriptionRequest $request, int $id): JsonResponse
    {
        $subscription = $this->subscriptionService->updateSubscription($id, $request->validated());
        
        if (!$subscription) {
            return response()->json([
                'success' => false,
                'message' => 'Subscription not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Subscription updated successfully',
            'data' => new CompanySubscriptionResource($subscription)
        ]);
    }

    /**
     * Cancel a subscription.
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $reason = $request->get('reason');
        $subscription = $this->subscriptionService->cancelSubscription($id, $reason);
        
        if (!$subscription) {
            return response()->json([
                'success' => false,
                'message' => 'Subscription not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Subscription cancelled successfully',
            'data' => new CompanySubscriptionResource($subscription)
        ]);
    }

    /**
     * Renew a subscription.
     */
    public function renew(int $id): JsonResponse
    {
        $subscription = $this->subscriptionService->renewSubscription($id);
        
        if (!$subscription) {
            return response()->json([
                'success' => false,
                'message' => 'Subscription not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Subscription renewed successfully',
            'data' => new CompanySubscriptionResource($subscription)
        ]);
    }

    /**
     * Get subscription statistics.
     */
    public function stats(): JsonResponse
    {
        $stats = $this->subscriptionService->getSubscriptionStats();
        
        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get usage statistics for a company.
     */
    public function usageStats(int $companyId): JsonResponse
    {
        $stats = $this->subscriptionService->getCompanyUsageStats($companyId);
        
        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Check if company can perform an action.
     */
    public function checkPermission(Request $request, int $companyId): JsonResponse
    {
        try {
            $action = $request->get('action');
            $workerId = $request->get('worker_id');
            $jobId = $request->get('job_id');

            $canPerform = match($action) {
                'post_job' => $this->subscriptionService->canCompanyPostJob($companyId),
                'view_profile' => $this->subscriptionService->canCompanyViewProfile($companyId),
                'view_worker_profile' => $workerId ? $this->subscriptionService->canCompanyViewWorkerProfile($companyId, $workerId, $jobId) : false,
                'contact_worker' => $workerId ? $this->subscriptionService->canCompanyContactWorker($companyId, $workerId) : false,
                'view_applications' => $this->subscriptionService->canCompanyViewApplications($companyId),
                'download_cv' => $workerId ? $this->subscriptionService->canCompanyDownloadCV($companyId, $workerId) : false,
                default => false
            };

            \Log::info('Permission check result', [
                'company_id' => $companyId,
                'action' => $action,
                'worker_id' => $workerId,
                'job_id' => $jobId,
                'can_perform' => $canPerform
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'can_perform' => $canPerform,
                    'action' => $action
                ]
            ]);
        } catch (\Exception $e) {
            \Log::error('Error checking permission', [
                'company_id' => $companyId,
                'action' => $request->get('action'),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to check permission',
                'data' => [
                    'can_perform' => false,
                    'action' => $request->get('action')
                ]
            ], 500);
        }
    }

    /**
     * Record usage for a company.
     */
    public function recordUsage(Request $request, int $companyId): JsonResponse
    {
        $action = $request->get('action');
        $workerId = $request->get('worker_id');

        $recorded = match($action) {
            'job_post' => $this->subscriptionService->recordJobPost($companyId),
            'profile_view' => $this->subscriptionService->recordProfileView($companyId),
            'cv_download' => $workerId ? $this->subscriptionService->recordCvDownload($companyId, $workerId) : false,
            default => false
        };

        if (!$recorded) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to record usage. Check subscription limits.'
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'Usage recorded successfully'
        ]);
    }

    /**
     * Get subscriptions expiring soon.
     */
    public function expiringSoon(Request $request): AnonymousResourceCollection
    {
        $days = $request->get('days', 7);
        $subscriptions = $this->subscriptionService->getExpiringSoon($days);
        
        return CompanySubscriptionResource::collection($subscriptions);
    }
}
