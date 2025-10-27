<?php

namespace App\Application\Services;

use App\Models\UserSubscription;
use App\Models\User;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;

/**
 * User Subscription Service
 * 
 * Handles business logic for user subscriptions
 */
class UserSubscriptionService
{
    /**
     * Get all user subscriptions with pagination.
     */
    public function getAllSubscriptions(int $page = 1, int $limit = 15): LengthAwarePaginator
    {
        return UserSubscription::with(['user', 'subscriptionPlan'])
            ->orderBy('created_at', 'desc')
            ->paginate($limit, ['*'], 'page', $page);
    }

    /**
     * Get subscriptions for a specific user.
     */
    public function getUserSubscriptions(int $userId): Collection
    {
        return UserSubscription::where('user_id', $userId)
            ->with('subscriptionPlan')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get active subscription for a user.
     */
    public function getUserActiveSubscription(int $userId): ?UserSubscription
    {
        return UserSubscription::where('user_id', $userId)
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->with('subscriptionPlan')
            ->first();
    }

    /**
     * Create a new subscription for a user.
     */
    public function createSubscription(int $userId, int $planId, array $additionalData = []): UserSubscription
    {
        $plan = SubscriptionPlan::find($planId);
        if (!$plan) {
            throw new \InvalidArgumentException('Subscription plan not found');
        }

        $user = User::find($userId);
        if (!$user) {
            throw new \InvalidArgumentException('User not found');
        }

        // Cancel any existing active subscription
        $this->cancelActiveSubscription($userId);

        $startsAt = now();
        $expiresAt = $startsAt->copy()->addMonths($plan->duration_months);

        // Remove date fields from additional data to prevent overriding calculated dates
        $filteredAdditionalData = $additionalData;
        unset($filteredAdditionalData['starts_at'], $filteredAdditionalData['expires_at']);

        $subscriptionData = array_merge([
            'user_id' => $userId,
            'subscription_plan_id' => $planId,
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'status' => 'active',
            'amount_paid' => $plan->price,
        ], $filteredAdditionalData);

        return UserSubscription::create($subscriptionData);
    }

    /**
     * Update an existing subscription.
     */
    public function updateSubscription(int $subscriptionId, array $data): UserSubscription
    {
        $subscription = UserSubscription::find($subscriptionId);
        if (!$subscription) {
            throw new \InvalidArgumentException('Subscription not found');
        }

        // If subscription plan is being changed, recalculate dates
        if (isset($data['subscription_plan_id']) && $data['subscription_plan_id'] != $subscription->subscription_plan_id) {
            $plan = SubscriptionPlan::find($data['subscription_plan_id']);
            if (!$plan) {
                throw new \InvalidArgumentException('Subscription plan not found');
            }

            // Recalculate dates based on new plan
            $startsAt = $subscription->starts_at; // Keep original start date
            $expiresAt = $startsAt->copy()->addMonths($plan->duration_months);

            // Remove date fields from data to prevent overriding calculated dates
            $filteredData = $data;
            unset($filteredData['starts_at'], $filteredData['expires_at']);

            $updateData = array_merge($filteredData, [
                'expires_at' => $expiresAt,
                'amount_paid' => $plan->price, // Update price to match new plan
            ]);

            $subscription->update($updateData);
        } else {
            // For other updates, just update the fields without changing dates
            $filteredData = $data;
            unset($filteredData['starts_at'], $filteredData['expires_at']);
            $subscription->update($filteredData);
        }

        return $subscription->fresh();
    }

    /**
     * Cancel an active subscription.
     */
    public function cancelSubscription(int $subscriptionId, string $reason = null): bool
    {
        $subscription = UserSubscription::find($subscriptionId);
        if (!$subscription || $subscription->status !== 'active') {
            return false;
        }

        return $subscription->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);
    }

    /**
     * Cancel active subscription for a user.
     */
    public function cancelActiveSubscription(int $userId): bool
    {
        $activeSubscription = $this->getUserActiveSubscription($userId);
        if (!$activeSubscription) {
            return false;
        }

        return $this->cancelSubscription($activeSubscription->id, 'New subscription created');
    }

    /**
     * Extend a subscription.
     */
    public function extendSubscription(int $subscriptionId, int $months): bool
    {
        $subscription = UserSubscription::find($subscriptionId);
        if (!$subscription || $subscription->status !== 'active') {
            return false;
        }

        $newExpiresAt = Carbon::parse($subscription->expires_at)->addMonths($months);
        return $subscription->update(['expires_at' => $newExpiresAt]);
    }

    /**
     * Get subscription statistics.
     */
    public function getSubscriptionStats(): array
    {
        $totalSubscriptions = UserSubscription::count();
        $activeSubscriptions = UserSubscription::active()->count();
        $expiredSubscriptions = UserSubscription::expired()->count();
        $cancelledSubscriptions = UserSubscription::where('status', 'cancelled')->count();

        return [
            'total' => $totalSubscriptions,
            'active' => $activeSubscriptions,
            'expired' => $expiredSubscriptions,
            'cancelled' => $cancelledSubscriptions,
        ];
    }

    /**
     * Get subscriptions expiring soon (within 7 days).
     */
    public function getExpiringSubscriptions(int $days = 7): Collection
    {
        return UserSubscription::where('status', 'active')
            ->where('expires_at', '<=', now()->addDays($days))
            ->where('expires_at', '>', now())
            ->with(['user', 'subscriptionPlan'])
            ->get();
    }

    /**
     * Check if user has active subscription.
     */
    public function hasActiveSubscription(int $userId): bool
    {
        return $this->getUserActiveSubscription($userId) !== null;
    }

    /**
     * Get user's subscription plan priority for job visibility.
     */
    public function getUserSubscriptionPriority(int $userId): int
    {
        $activeSubscription = $this->getUserActiveSubscription($userId);
        if (!$activeSubscription) {
            return 0; // No subscription = lowest priority
        }

        return $activeSubscription->subscriptionPlan->priority_order;
    }

    /**
     * Toggle user subscription status (activate/deactivate).
     */
    public function toggleUserSubscriptionStatus(int $userId, string $status): bool
    {
        $subscription = UserSubscription::where('user_id', $userId)
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->first();

        if (!$subscription) {
            return false;
        }

        return $subscription->update(['status' => $status]);
    }
}
