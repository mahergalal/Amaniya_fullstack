<?php

namespace App\Application\Services;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Subscription Plan Service
 * 
 * Handles business logic for subscription plans
 */
class SubscriptionPlanService
{
    /**
     * Get all active subscription plans ordered by priority.
     */
    public function getActivePlans(): Collection
    {
        return SubscriptionPlan::active()
            ->byPriority()
            ->get();
    }

    /**
     * Get all subscription plans with pagination.
     */
    public function getAllPlans(int $page = 1, int $limit = 15): LengthAwarePaginator
    {
        return SubscriptionPlan::orderBy('priority_order', 'desc')
            ->paginate($limit, ['*'], 'page', $page);
    }

    /**
     * Get a subscription plan by ID.
     */
    public function getPlanById(int $id): ?SubscriptionPlan
    {
        return SubscriptionPlan::find($id);
    }

    /**
     * Get a subscription plan by slug.
     */
    public function getPlanBySlug(string $slug): ?SubscriptionPlan
    {
        return SubscriptionPlan::where('slug', $slug)->first();
    }

    /**
     * Create a new subscription plan.
     */
    public function createPlan(array $data): SubscriptionPlan
    {
        return SubscriptionPlan::create($data);
    }

    /**
     * Update a subscription plan.
     */
    public function updatePlan(int $id, array $data): bool
    {
        $plan = $this->getPlanById($id);
        if (!$plan) {
            return false;
        }

        return $plan->update($data);
    }

    /**
     * Delete a subscription plan.
     */
    public function deletePlan(int $id): bool
    {
        $plan = $this->getPlanById($id);
        if (!$plan) {
            return false;
        }

        return $plan->delete();
    }

    /**
     * Toggle plan active status.
     */
    public function togglePlanStatus(int $id): bool
    {
        $plan = $this->getPlanById($id);
        if (!$plan) {
            return false;
        }

        return $plan->update(['is_active' => !$plan->is_active]);
    }

    /**
     * Get plan statistics.
     */
    public function getPlanStats(): array
    {
        $totalPlans = SubscriptionPlan::count();
        $activePlans = SubscriptionPlan::active()->count();
        $inactivePlans = $totalPlans - $activePlans;

        return [
            'total' => $totalPlans,
            'active' => $activePlans,
            'inactive' => $inactivePlans,
        ];
    }
}
