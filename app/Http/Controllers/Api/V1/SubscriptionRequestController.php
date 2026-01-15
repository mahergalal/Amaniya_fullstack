<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\HasApiResponse;
use App\Http\Resources\SubscriptionRequestResource;
use App\Application\Services\SubscriptionRequestService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Subscription Request Controller
 * 
 * Handles API endpoints for subscription request management
 */
class SubscriptionRequestController extends Controller
{
    use HasApiResponse;

    public function __construct(
        private SubscriptionRequestService $subscriptionRequestService
    ) {}

    /**
     * Display a listing of subscription requests.
     * 
     * @OA\Get(
     *     path="/api/v1/subscription-requests",
     *     tags={"Subscription Requests"},
     *     summary="Get all subscription requests",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="limit",
     *         in="query",
     *         description="Items per page",
     *         required=false,
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="Filter by status",
     *         required=false,
     *         @OA\Schema(type="string", enum={"pending", "approved", "rejected"})
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Subscription requests retrieved successfully"
     *     )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $page = $request->integer('page', 1);
            $limit = $request->integer('limit', 15);
            $status = $request->string('status')->toString();

            $requests = $this->subscriptionRequestService->getAllRequests($page, $limit, $status ?: null);

            return $this->success(
                SubscriptionRequestResource::collection($requests->items()),
                'Subscription requests retrieved successfully',
                200,
                [
                    'total' => $requests->total(),
                    'per_page' => $requests->perPage(),
                    'current_page' => $requests->currentPage(),
                    'last_page' => $requests->lastPage(),
                ]
            );
        } catch (\Exception $e) {
            return $this->error(
                ['message' => $e->getMessage()],
                'Failed to retrieve subscription requests',
                500
            );
        }
    }

    /**
     * Store a newly created subscription request.
     * 
     * @OA\Post(
     *     path="/api/v1/subscription-requests",
     *     tags={"Subscription Requests"},
     *     summary="Create a subscription request",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"subscription_plan_id"},
     *             @OA\Property(property="subscription_plan_id", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Subscription request created successfully"
     *     )
     * )
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'subscription_plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
            ]);

            $subscriptionRequest = $this->subscriptionRequestService->createRequest(
                Auth::id(),
                $validated['subscription_plan_id']
            );

            return $this->success(
                new SubscriptionRequestResource($subscriptionRequest->load(['user.workerProfile', 'subscriptionPlan'])),
                'Subscription request created successfully',
                201
            );
        } catch (\InvalidArgumentException $e) {
            return $this->error(
                ['message' => $e->getMessage()],
                $e->getMessage(),
                400
            );
        } catch (\Exception $e) {
            return $this->error(
                ['message' => $e->getMessage()],
                'Failed to create subscription request',
                500
            );
        }
    }

    /**
     * Approve a subscription request.
     * 
     * @OA\Post(
     *     path="/api/v1/subscription-requests/{id}/approve",
     *     tags={"Subscription Requests"},
     *     summary="Approve a subscription request",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Subscription request approved successfully"
     *     )
     * )
     */
    public function approve(int $id): JsonResponse
    {
        try {
            $subscriptionRequest = $this->subscriptionRequestService->approveRequest(
                $id,
                Auth::id()
            );

            return $this->success(
                new SubscriptionRequestResource($subscriptionRequest),
                'Subscription request approved successfully'
            );
        } catch (\InvalidArgumentException $e) {
            return $this->error(
                ['message' => $e->getMessage()],
                $e->getMessage(),
                400
            );
        } catch (\Exception $e) {
            return $this->error(
                ['message' => $e->getMessage()],
                'Failed to approve subscription request',
                500
            );
        }
    }

    /**
     * Reject a subscription request.
     * 
     * @OA\Post(
     *     path="/api/v1/subscription-requests/{id}/reject",
     *     tags={"Subscription Requests"},
     *     summary="Reject a subscription request",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="reason", type="string", example="Incomplete profile")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Subscription request rejected successfully"
     *     )
     * )
     */
    public function reject(Request $request, int $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'reason' => ['nullable', 'string', 'max:500'],
            ]);

            $subscriptionRequest = $this->subscriptionRequestService->rejectRequest(
                $id,
                Auth::id(),
                $validated['reason'] ?? null
            );

            return $this->success(
                new SubscriptionRequestResource($subscriptionRequest),
                'Subscription request rejected successfully'
            );
        } catch (\InvalidArgumentException $e) {
            return $this->error(
                ['message' => $e->getMessage()],
                $e->getMessage(),
                400
            );
        } catch (\Exception $e) {
            return $this->error(
                ['message' => $e->getMessage()],
                'Failed to reject subscription request',
                500
            );
        }
    }

    /**
     * Get subscription request statistics.
     * 
     * @OA\Get(
     *     path="/api/v1/subscription-requests/stats",
     *     tags={"Subscription Requests"},
     *     summary="Get subscription request statistics",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Statistics retrieved successfully"
     *     )
     * )
     */
    public function stats(): JsonResponse
    {
        try {
            $stats = $this->subscriptionRequestService->getRequestStats();

            return $this->success(
                $stats,
                'Statistics retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->error(
                ['message' => $e->getMessage()],
                'Failed to retrieve statistics',
                500
            );
        }
    }

    /**
     * Get current user's subscription requests.
     * 
     * @OA\Get(
     *     path="/api/v1/subscriptions/my-subscription-requests",
     *     tags={"Subscription Requests"},
     *     summary="Get current user's subscription requests",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Subscription requests retrieved successfully"
     *     )
     * )
     */
    public function myRequests(): JsonResponse
    {
        try {
            $requests = $this->subscriptionRequestService->getUserRequests(Auth::id());

            return $this->success(
                SubscriptionRequestResource::collection($requests),
                'Subscription requests retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->error(
                ['message' => $e->getMessage()],
                'Failed to retrieve subscription requests',
                500
            );
        }
    }
}
