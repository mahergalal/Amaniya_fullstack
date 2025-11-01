<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserSubscriptionRequest;
use App\Application\Services\UserSubscriptionService;
use App\Http\Resources\UserSubscriptionResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * User Subscription Controller
 * 
 * Handles API endpoints for user subscription management
 */
class UserSubscriptionController extends Controller
{
    public function __construct(
        private UserSubscriptionService $userSubscriptionService
    ) {}

    /**
     * Display a listing of user subscriptions.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $page = $request->integer('page', 1);
            $limit = $request->integer('limit', 15);
            $subscriptions = $this->userSubscriptionService->getAllSubscriptions($page, $limit);

            return response()->json([
                'success' => true,
                'data' => UserSubscriptionResource::collection($subscriptions),
                'message' => 'User subscriptions retrieved successfully',
                'pagination' => [
                    'total' => $subscriptions->total(),
                    'cursor' => $subscriptions->hasMorePages() ? $subscriptions->nextPageUrl() : null
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve user subscriptions',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created user subscription.
     */
    public function store(UserSubscriptionRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $subscription = $this->userSubscriptionService->createSubscription(
                $data['user_id'],
                $data['subscription_plan_id'],
                $data
            );

            return response()->json([
                'success' => true,
                'data' => new UserSubscriptionResource($subscription),
                'message' => 'User subscription created successfully'
            ], 201);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create user subscription',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified user subscription.
     */
    public function show(string $id): JsonResponse
    {
        try {
            $subscription = \App\Models\UserSubscription::with(['user', 'subscriptionPlan'])->find((int) $id);

            if (!$subscription) {
                return response()->json([
                    'success' => false,
                    'message' => 'User subscription not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => new UserSubscriptionResource($subscription),
                'message' => 'User subscription retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve user subscription',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified user subscription.
     */
    public function update(UserSubscriptionRequest $request, string $id): JsonResponse
    {
        try {
            $data = $request->validated();
            $subscription = $this->userSubscriptionService->updateSubscription((int) $id, $data);

            return response()->json([
                'success' => true,
                'data' => new UserSubscriptionResource($subscription),
                'message' => 'User subscription updated successfully'
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update user subscription',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified user subscription.
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $subscription = \App\Models\UserSubscription::find((int) $id);

            if (!$subscription) {
                return response()->json([
                    'success' => false,
                    'message' => 'User subscription not found'
                ], 404);
            }

            $subscription->delete();

            return response()->json([
                'success' => true,
                'message' => 'User subscription deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete user subscription',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancel a user subscription.
     */
    public function cancel(string $id, Request $request): JsonResponse
    {
        try {
            $reason = $request->input('reason');
            $cancelled = $this->userSubscriptionService->cancelSubscription((int) $id, $reason);

            if (!$cancelled) {
                return response()->json([
                    'success' => false,
                    'message' => 'User subscription not found or already cancelled'
                ], 404);
            }

            $subscription = \App\Models\UserSubscription::with(['user', 'subscriptionPlan'])->find((int) $id);

            return response()->json([
                'success' => true,
                'data' => new UserSubscriptionResource($subscription),
                'message' => 'User subscription cancelled successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel user subscription',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Extend a user subscription.
     */
    public function extend(string $id, Request $request): JsonResponse
    {
        try {
            $months = $request->integer('months', 1);
            $extended = $this->userSubscriptionService->extendSubscription((int) $id, $months);

            if (!$extended) {
                return response()->json([
                    'success' => false,
                    'message' => 'User subscription not found or not active'
                ], 404);
            }

            $subscription = \App\Models\UserSubscription::with(['user', 'subscriptionPlan'])->find((int) $id);

            return response()->json([
                'success' => true,
                'data' => new UserSubscriptionResource($subscription),
                'message' => 'User subscription extended successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to extend user subscription',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user subscriptions for a specific user.
     */
    public function getUserSubscriptions(string $userId): JsonResponse
    {
        try {
            $subscriptions = $this->userSubscriptionService->getUserSubscriptions((int) $userId);

            return response()->json([
                'success' => true,
                'data' => UserSubscriptionResource::collection($subscriptions),
                'message' => 'User subscriptions retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve user subscriptions',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get active subscription for a specific user.
     */
    public function getUserActiveSubscription(string $userId): JsonResponse
    {
        try {
            $subscription = $this->userSubscriptionService->getUserActiveSubscription((int) $userId);

            if (!$subscription) {
                return response()->json([
                    'success' => true,
                    'data' => null,
                    'message' => 'No active subscription found for user'
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => new UserSubscriptionResource($subscription),
                'message' => 'Active user subscription retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve active user subscription',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get subscription statistics.
     */
    public function stats(): JsonResponse
    {
        try {
            $stats = $this->userSubscriptionService->getSubscriptionStats();

            return response()->json([
                'success' => true,
                'data' => $stats,
                'message' => 'Subscription statistics retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve subscription statistics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle subscription status (activate/deactivate).
     */
    public function toggleStatus(Request $request, string $userId): JsonResponse
    {
        try {
            $status = $request->input('status');
            
            if (!in_array($status, ['active', 'inactive'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid status. Must be "active" or "inactive"'
                ], 400);
            }

            $updated = $this->userSubscriptionService->toggleUserSubscriptionStatus((int) $userId, $status);

            if (!$updated) {
                return response()->json([
                    'success' => false,
                    'message' => 'User subscription not found or update failed'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => "Subscription status updated to {$status} successfully"
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update subscription status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get subscriptions expiring soon.
     */
    public function expiring(Request $request): JsonResponse
    {
        try {
            $days = $request->integer('days', 7);
            $subscriptions = $this->userSubscriptionService->getExpiringSubscriptions($days);

            return response()->json([
                'success' => true,
                'data' => UserSubscriptionResource::collection($subscriptions),
                'message' => 'Expiring subscriptions retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve expiring subscriptions',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
