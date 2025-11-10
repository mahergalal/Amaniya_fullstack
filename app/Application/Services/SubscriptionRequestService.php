<?php

namespace App\Application\Services;

use App\Models\SubscriptionRequest;
use App\Models\User;
use App\Models\SubscriptionPlan;
use App\Models\UserSubscription;
use App\Application\Services\UserSubscriptionService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;

/**
 * Subscription Request Service
 * 
 * Handles business logic for subscription requests
 */
class SubscriptionRequestService
{
    public function __construct(
        private UserSubscriptionService $userSubscriptionService
    ) {}

    /**
     * Get all subscription requests with pagination.
     */
    public function getAllRequests(int $page = 1, int $limit = 15, ?string $status = null): LengthAwarePaginator
    {
        $query = SubscriptionRequest::with(['user.workerProfile', 'subscriptionPlan', 'reviewer'])
            ->orderBy('created_at', 'desc');

        if ($status) {
            $query->where('status', $status);
        }

        return $query->paginate($limit, ['*'], 'page', $page);
    }

    /**
     * Get subscription requests for a specific user.
     */
    public function getUserRequests(int $userId): Collection
    {
        return SubscriptionRequest::where('user_id', $userId)
            ->with('subscriptionPlan')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get pending subscription requests.
     */
    public function getPendingRequests(): Collection
    {
        return SubscriptionRequest::pending()
            ->with(['user', 'subscriptionPlan'])
            ->orderBy('created_at', 'asc')
            ->get();
    }

    /**
     * Create a new subscription request.
     */
    public function createRequest(int $userId, int $planId): SubscriptionRequest
    {
        $plan = SubscriptionPlan::find($planId);
        if (!$plan) {
            throw new \InvalidArgumentException('Subscription plan not found');
        }

        $user = User::find($userId);
        if (!$user) {
            throw new \InvalidArgumentException('User not found');
        }

        // Check if user already has a pending request for this plan
        $existingRequest = SubscriptionRequest::where('user_id', $userId)
            ->where('subscription_plan_id', $planId)
            ->where('status', 'pending')
            ->first();

        if ($existingRequest) {
            throw new \InvalidArgumentException('You already have a pending request for this plan');
        }

        return SubscriptionRequest::create([
            'user_id' => $userId,
            'subscription_plan_id' => $planId,
            'status' => 'pending',
        ]);
    }

    /**
     * Approve a subscription request.
     */
    public function approveRequest(int $requestId, int $reviewedBy): SubscriptionRequest
    {
        $request = SubscriptionRequest::find($requestId);
        if (!$request) {
            throw new \InvalidArgumentException('Subscription request not found');
        }

        if ($request->status !== 'pending') {
            throw new \InvalidArgumentException('Only pending requests can be approved');
        }

        // Create the subscription
        $this->userSubscriptionService->createSubscription(
            $request->user_id,
            $request->subscription_plan_id
        );

        // Update request status
        $request->update([
            'status' => 'approved',
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => now(),
        ]);

        return $request->fresh(['user.workerProfile', 'subscriptionPlan', 'reviewer']);
    }

    /**
     * Reject a subscription request.
     */
    public function rejectRequest(int $requestId, int $reviewedBy, ?string $reason = null): SubscriptionRequest
    {
        $request = SubscriptionRequest::find($requestId);
        if (!$request) {
            throw new \InvalidArgumentException('Subscription request not found');
        }

        if ($request->status !== 'pending') {
            throw new \InvalidArgumentException('Only pending requests can be rejected');
        }

        $request->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => now(),
        ]);

        return $request->fresh(['user.workerProfile', 'subscriptionPlan', 'reviewer']);
    }

    /**
     * Get subscription request statistics.
     */
    public function getRequestStats(): array
    {
        $totalRequests = SubscriptionRequest::count();
        $pendingRequests = SubscriptionRequest::pending()->count();
        $approvedRequests = SubscriptionRequest::approved()->count();
        $rejectedRequests = SubscriptionRequest::rejected()->count();

        return [
            'total' => $totalRequests,
            'pending' => $pendingRequests,
            'approved' => $approvedRequests,
            'rejected' => $rejectedRequests,
        ];
    }
}

