<?php

namespace App\Infrastructure\Repositories;

use App\Models\CompanySubscriptionPlan;
use App\Application\Interfaces\CompanySubscriptionPlanRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class CompanySubscriptionPlanRepository implements CompanySubscriptionPlanRepositoryInterface
{
    public function getAll(): Collection
    {
        return CompanySubscriptionPlan::all();
    }

    public function getActive(): Collection
    {
        return CompanySubscriptionPlan::active()->get();
    }

    public function getByPriority(): Collection
    {
        return CompanySubscriptionPlan::byPriority()->get();
    }

    public function findById(int $id): ?CompanySubscriptionPlan
    {
        return CompanySubscriptionPlan::find($id);
    }

    public function findBySlug(string $slug): ?CompanySubscriptionPlan
    {
        return CompanySubscriptionPlan::where('slug', $slug)->first();
    }

    public function create(array $data): CompanySubscriptionPlan
    {
        return CompanySubscriptionPlan::create($data);
    }

    public function update(int $id, array $data): ?CompanySubscriptionPlan
    {
        $plan = $this->findById($id);
        if ($plan) {
            $plan->update($data);
        }
        return $plan;
    }

    public function delete(int $id): bool
    {
        $plan = $this->findById($id);
        return $plan ? $plan->delete() : false;
    }

    public function count(): int
    {
        return CompanySubscriptionPlan::count();
    }

    public function countActive(): int
    {
        return CompanySubscriptionPlan::active()->count();
    }

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return CompanySubscriptionPlan::paginate($perPage);
    }

    public function search(string $query): Collection
    {
        return CompanySubscriptionPlan::where(function ($q) use ($query) {
            $q->where('name', 'like', "%{$query}%")
              ->orWhere('description', 'like', "%{$query}%");
        })->get();
    }

    public function getWithSubscriptionCounts(): Collection
    {
        return CompanySubscriptionPlan::withCount('companySubscriptions')->get();
    }
}
