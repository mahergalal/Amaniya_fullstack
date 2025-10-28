<?php

namespace App\Application\Interfaces;

use App\Models\CompanySubscriptionPlan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface CompanySubscriptionPlanRepositoryInterface
{
    public function getAll(): Collection;
    public function getActive(): Collection;
    public function getByPriority(): Collection;
    public function findById(int $id): ?CompanySubscriptionPlan;
    public function findBySlug(string $slug): ?CompanySubscriptionPlan;
    public function create(array $data): CompanySubscriptionPlan;
    public function update(int $id, array $data): ?CompanySubscriptionPlan;
    public function delete(int $id): bool;
    public function count(): int;
    public function countActive(): int;
    public function paginate(int $perPage = 15): LengthAwarePaginator;
    public function search(string $query): Collection;
    public function getWithSubscriptionCounts(): Collection;
}
