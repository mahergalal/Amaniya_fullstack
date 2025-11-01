<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubscriptionPlanRequest;
use App\Application\Services\SubscriptionPlanService;
use App\Http\Resources\SubscriptionPlanResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * Subscription Plan Controller
 * 
 * Handles API endpoints for subscription plan management
 */
class SubscriptionPlanController extends Controller
{
    public function __construct(
        private SubscriptionPlanService $subscriptionPlanService
    ) {}

    /**
     * Display a listing of subscription plans.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $activeOnly = $request->boolean('active_only', false);
            
            if ($activeOnly) {
                $plans = $this->subscriptionPlanService->getActivePlans();
                
                return response()->json([
                    'success' => true,
                    'data' => SubscriptionPlanResource::collection($plans),
                    'message' => 'Subscription plans retrieved successfully'
                ]);
            } else {
                $page = $request->integer('page', 1);
                $limit = $request->integer('limit', 15);
                $plans = $this->subscriptionPlanService->getAllPlans($page, $limit);

                return response()->json([
                    'success' => true,
                    'data' => SubscriptionPlanResource::collection($plans),
                    'message' => 'Subscription plans retrieved successfully',
                    'pagination' => [
                        'total' => $plans->total(),
                        'cursor' => $plans->hasMorePages() ? $plans->nextPageUrl() : null
                    ]
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve subscription plans',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created subscription plan.
     */
    public function store(SubscriptionPlanRequest $request): JsonResponse
    {
        try {
            $plan = $this->subscriptionPlanService->createPlan($request->validated());

            return response()->json([
                'success' => true,
                'data' => new SubscriptionPlanResource($plan),
                'message' => 'Subscription plan created successfully'
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create subscription plan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified subscription plan.
     */
    public function show(string $id): JsonResponse
    {
        try {
            $plan = $this->subscriptionPlanService->getPlanById((int) $id);

            if (!$plan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Subscription plan not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => new SubscriptionPlanResource($plan),
                'message' => 'Subscription plan retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve subscription plan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified subscription plan.
     */
    public function update(SubscriptionPlanRequest $request, string $id): JsonResponse
    {
        try {
            $updated = $this->subscriptionPlanService->updatePlan((int) $id, $request->validated());

            if (!$updated) {
                return response()->json([
                    'success' => false,
                    'message' => 'Subscription plan not found'
                ], 404);
            }

            $plan = $this->subscriptionPlanService->getPlanById((int) $id);

            return response()->json([
                'success' => true,
                'data' => new SubscriptionPlanResource($plan),
                'message' => 'Subscription plan updated successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update subscription plan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified subscription plan.
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $deleted = $this->subscriptionPlanService->deletePlan((int) $id);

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
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete subscription plan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle subscription plan active status.
     */
    public function toggleStatus(string $id): JsonResponse
    {
        try {
            $toggled = $this->subscriptionPlanService->togglePlanStatus((int) $id);

            if (!$toggled) {
                return response()->json([
                    'success' => false,
                    'message' => 'Subscription plan not found'
                ], 404);
            }

            $plan = $this->subscriptionPlanService->getPlanById((int) $id);

            return response()->json([
                'success' => true,
                'data' => new SubscriptionPlanResource($plan),
                'message' => 'Subscription plan status updated successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update subscription plan status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get subscription plan statistics.
     */
    public function stats(): JsonResponse
    {
        try {
            $stats = $this->subscriptionPlanService->getPlanStats();

            return response()->json([
                'success' => true,
                'data' => $stats,
                'message' => 'Subscription plan statistics retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve subscription plan statistics',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
