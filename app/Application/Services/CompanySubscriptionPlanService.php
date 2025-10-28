<?php

namespace App\Application\Services;

use App\Models\CompanySubscriptionPlan;
use App\Application\Interfaces\CompanySubscriptionPlanRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class CompanySubscriptionPlanService
{
    public function __construct(
        private CompanySubscriptionPlanRepositoryInterface $repository
    ) {}

    /**
     * Get all subscription plans.
     */
    public function getAllPlans(): Collection
    {
        return $this->repository->getAll();
    }

    /**
     * Get active subscription plans.
     */
    public function getActivePlans(): Collection
    {
        return $this->repository->getActive();
    }

    /**
     * Get plans ordered by priority.
     */
    public function getPlansByPriority(): Collection
    {
        return $this->repository->getByPriority();
    }

    /**
     * Get a specific plan by ID.
     */
    public function getPlanById(int $id): ?CompanySubscriptionPlan
    {
        return $this->repository->findById($id);
    }

    /**
     * Get a specific plan by slug.
     */
    public function getPlanBySlug(string $slug): ?CompanySubscriptionPlan
    {
        return $this->repository->findBySlug($slug);
    }

    /**
     * Create a new subscription plan.
     */
    public function createPlan(array $data): CompanySubscriptionPlan
    {
        return $this->repository->create($data);
    }

    /**
     * Update a subscription plan.
     */
    public function updatePlan(int $id, array $data): ?CompanySubscriptionPlan
    {
        return $this->repository->update($id, $data);
    }

    /**
     * Delete a subscription plan.
     */
    public function deletePlan(int $id): bool
    {
        return $this->repository->delete($id);
    }

    /**
     * Toggle plan active status.
     */
    public function togglePlanStatus(int $id): ?CompanySubscriptionPlan
    {
        $plan = $this->repository->findById($id);
        if (!$plan) {
            return null;
        }

        $plan->update(['is_active' => !$plan->is_active]);
        return $plan;
    }

    /**
     * Get plan statistics.
     */
    public function getPlanStats(): array
    {
        $total = $this->repository->count();
        $active = $this->repository->countActive();
        $inactive = $total - $active;

        return [
            'total' => $total,
            'active' => $active,
            'inactive' => $inactive
        ];
    }

    /**
     * Get paginated plans.
     */
    public function getPaginatedPlans(int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->paginate($perPage);
    }

    /**
     * Search plans by name or description.
     */
    public function searchPlans(string $query): Collection
    {
        return $this->repository->search($query);
    }

    /**
     * Get plans with subscription counts.
     */
    public function getPlansWithStats(): Collection
    {
        return $this->repository->getWithSubscriptionCounts();
    }

    /**
     * Update plan limits (for super admin).
     */
    public function updatePlanLimits(int $id, array $limits): ?CompanySubscriptionPlan
    {
        $plan = $this->repository->findById($id);
        if (!$plan) {
            return null;
        }

        $allowedFields = ['job_posts_limit', 'profile_views_limit', 'cv_downloads_limit'];
        $updateData = array_intersect_key($limits, array_flip($allowedFields));

        if (empty($updateData)) {
            return $plan;
        }

        $plan->update($updateData);
        return $plan;
    }
}
