<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Application\Services\CompanySubscriptionPlanService;
use App\Http\Requests\CompanySubscriptionPlanRequest;
use App\Http\Resources\CompanySubscriptionPlanResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CompanySubscriptionPlanController extends Controller
{
    public function __construct(
        private CompanySubscriptionPlanService $subscriptionPlanService
    ) {}

    /**
     * Display a listing of company subscription plans.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $plans = $this->subscriptionPlanService->getPlansByPriority();
        return CompanySubscriptionPlanResource::collection($plans);
    }

    /**
     * Display active subscription plans.
     */
    public function active(): AnonymousResourceCollection
    {
        $plans = $this->subscriptionPlanService->getActivePlans();
        return CompanySubscriptionPlanResource::collection($plans);
    }

    /**
     * Store a newly created subscription plan.
     */
    public function store(CompanySubscriptionPlanRequest $request): JsonResponse
    {
        $plan = $this->subscriptionPlanService->createPlan($request->validated());
        
        return response()->json([
            'success' => true,
            'message' => 'Subscription plan created successfully',
            'data' => new CompanySubscriptionPlanResource($plan)
        ], 201);
    }

    /**
     * Display the specified subscription plan.
     */
    public function show(int $id): JsonResponse
    {
        $plan = $this->subscriptionPlanService->getPlanById($id);
        
        if (!$plan) {
            return response()->json([
                'success' => false,
                'message' => 'Subscription plan not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new CompanySubscriptionPlanResource($plan)
        ]);
    }

    /**
     * Update the specified subscription plan.
     */
    public function update(CompanySubscriptionPlanRequest $request, int $id): JsonResponse
    {
        $plan = $this->subscriptionPlanService->updatePlan($id, $request->validated());
        
        if (!$plan) {
            return response()->json([
                'success' => false,
                'message' => 'Subscription plan not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Subscription plan updated successfully',
            'data' => new CompanySubscriptionPlanResource($plan)
        ]);
    }

    /**
     * Remove the specified subscription plan.
     */
    public function destroy(int $id): JsonResponse
    {
        $deleted = $this->subscriptionPlanService->deletePlan($id);
        
        if (!$deleted) {
            return response()->json([
                'success' => false,
                'message' => 'Subscription plan not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Subscription plan deleted successfully'
        ]);
    }

    /**
     * Toggle plan active status.
     */
    public function toggleStatus(int $id): JsonResponse
    {
        $plan = $this->subscriptionPlanService->togglePlanStatus($id);
        
        if (!$plan) {
            return response()->json([
                'success' => false,
                'message' => 'Subscription plan not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Plan status updated successfully',
            'data' => new CompanySubscriptionPlanResource($plan)
        ]);
    }

    /**
     * Get plan statistics.
     */
    public function stats(): JsonResponse
    {
        $stats = $this->subscriptionPlanService->getPlanStats();
        
        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Update plan limits (super admin only).
     */
    public function updateLimits(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'job_posts_limit' => 'integer|min:0',
            'profile_views_limit' => 'integer|min:0',
            'cv_downloads_limit' => 'integer|min:0'
        ]);

        $plan = $this->subscriptionPlanService->updatePlanLimits($id, $request->all());
        
        if (!$plan) {
            return response()->json([
                'success' => false,
                'message' => 'Subscription plan not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Plan limits updated successfully',
            'data' => new CompanySubscriptionPlanResource($plan)
        ]);
    }

    /**
     * Search plans.
     */
    public function search(Request $request): AnonymousResourceCollection
    {
        $query = $request->get('q', '');
        $plans = $this->subscriptionPlanService->searchPlans($query);
        
        return CompanySubscriptionPlanResource::collection($plans);
    }
}
