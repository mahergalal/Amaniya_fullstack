<?php

namespace App\Infrastructure\Repositories;

use App\Models\CompanySubscription;
use App\Application\Interfaces\CompanySubscriptionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;

class CompanySubscriptionRepository implements CompanySubscriptionRepositoryInterface
{
    public function getAll(): Collection
    {
        return CompanySubscription::with(['company', 'subscriptionPlan'])->get();
    }

    public function getActive(): Collection
    {
        return CompanySubscription::active()->with(['company', 'subscriptionPlan'])->get();
    }

    public function getByCompany(int $companyId): Collection
    {
        return CompanySubscription::where('company_id', $companyId)
            ->with(['subscriptionPlan'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getActiveByCompany(int $companyId): ?CompanySubscription
    {
        return CompanySubscription::where('company_id', $companyId)
            ->active()
            ->with(['subscriptionPlan'])
            ->first();
    }

    public function findById(int $id): ?CompanySubscription
    {
        return CompanySubscription::with(['company', 'subscriptionPlan'])->find($id);
    }

    public function create(array $data): CompanySubscription
    {
        return CompanySubscription::create($data);
    }

    public function update(int $id, array $data): ?CompanySubscription
    {
        $subscription = $this->findById($id);
        if ($subscription) {
            $subscription->update($data);
        }
        return $subscription;
    }

    public function delete(int $id): bool
    {
        $subscription = $this->findById($id);
        return $subscription ? $subscription->delete() : false;
    }

    public function count(): int
    {
        return CompanySubscription::count();
    }

    public function countActive(): int
    {
        return CompanySubscription::active()->count();
    }

    public function countExpired(): int
    {
        return CompanySubscription::expired()->count();
    }

    public function countCancelled(): int
    {
        return CompanySubscription::where('status', 'cancelled')->count();
    }

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return CompanySubscription::with(['company', 'subscriptionPlan'])->paginate($perPage);
    }

    public function getExpiringSoon(int $days = 7): Collection
    {
        $expiryDate = Carbon::now()->addDays($days);
        
        return CompanySubscription::where('status', 'active')
            ->where('expires_at', '<=', $expiryDate)
            ->where('expires_at', '>', Carbon::now())
            ->with(['company', 'subscriptionPlan'])
            ->get();
    }
}
