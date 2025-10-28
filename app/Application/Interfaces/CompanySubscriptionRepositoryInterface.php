<?php

namespace App\Application\Interfaces;

use App\Models\CompanySubscription;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface CompanySubscriptionRepositoryInterface
{
    public function getAll(): Collection;
    public function getActive(): Collection;
    public function getByCompany(int $companyId): Collection;
    public function getActiveByCompany(int $companyId): ?CompanySubscription;
    public function findById(int $id): ?CompanySubscription;
    public function create(array $data): CompanySubscription;
    public function update(int $id, array $data): ?CompanySubscription;
    public function delete(int $id): bool;
    public function count(): int;
    public function countActive(): int;
    public function countExpired(): int;
    public function countCancelled(): int;
    public function paginate(int $perPage = 15): LengthAwarePaginator;
    public function getExpiringSoon(int $days = 7): Collection;
}
