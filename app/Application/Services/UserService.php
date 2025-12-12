<?php

namespace App\Application\Services;

use App\Application\Interfaces\UserServiceInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Models\User;
use App\Enums\UserStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * User Service
 *
 * Coordinates user-related business logic and data access.
 */
class UserService implements UserServiceInterface
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository
    ) {}

    public function getUsersPaginated(array $filters, int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        // Build base query with optional filters and subscription information
        /** @var Builder $query */
        $query = User::query()
            ->with(['workerProfile', 'company', 'activeSubscription.subscriptionPlan']);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['role'])) {
            $query->role($filters['role']);
        }

        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortDirection = strtolower($filters['sort_direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortDirection);

        $users = $query->distinct()->paginate($perPage);

        // Add subscription information to each user
        $users->getCollection()->transform(function ($user) {
            if ($user->activeSubscription) {
                $user->subscription_plan_name = $user->activeSubscription->subscriptionPlan->name;
                $user->subscription_plan_slug = $user->activeSubscription->subscriptionPlan->slug;
                $user->subscription_priority_order = $user->activeSubscription->subscriptionPlan->priority_order;
                $user->subscription_status = $user->activeSubscription->status;
            } else {
                $user->subscription_plan_name = null;
                $user->subscription_plan_slug = null;
                $user->subscription_priority_order = null;
                $user->subscription_status = null;
            }
            return $user;
        });

        return $users;
    }

    public function getUserById(int $id): ?User
    {
        return $this->userRepository->findById($id);
    }

    public function createUser(array $data): User
    {
        $user = $this->userRepository->create($data);
        
        // Assign role if provided
        if (!empty($data['role'])) {
            try {
                // Check if role exists, if not create it
                $role = \Spatie\Permission\Models\Role::firstOrCreate(
                    ['name' => $data['role']],
                    ['guard_name' => 'web']
                );
                $user->syncRoles([$data['role']]);
            } catch (\Exception $e) {
                \Log::error('Failed to assign role to user', [
                    'user_id' => $user->id,
                    'role' => $data['role'],
                    'error' => $e->getMessage()
                ]);
                // Continue without role assignment rather than failing completely
            }
        }
        
        return $user->fresh();
    }

    public function updateUser(int $id, array $data): ?User
    {
        $user = $this->userRepository->findById($id);
        if (!$user) {
            return null;
        }

        $updated = $this->userRepository->update($user, $data);
        if (array_key_exists('role', $data) && $data['role']) {
            $updated->syncRoles([$data['role']]);
        }
        return $updated;
    }

    public function deleteUser(int $id): bool
    {
        $user = $this->userRepository->findById($id);
        if (!$user) {
            return false;
        }
        return $this->userRepository->delete($user);
    }

    public function getCompanyAdmins(): Collection
    {
        return $this->userRepository->getCompanyAdmins();
    }

    public function getCompanyAdminsPaginated(array $filters = [], int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        return $this->userRepository->getCompanyAdminsPaginated($filters, $perPage, $page);
    }

    public function getWorkers(): Collection
    {
        return $this->userRepository->getWorkers();
    }

    public function getWorkersPaginated(array $filters = [], int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        return $this->userRepository->getWorkersPaginated($filters, $perPage, $page);
    }

    public function getUsersByStatus(UserStatus $status): Collection
    {
        return $this->userRepository->getByStatus($status);
    }

    public function getActiveUsers(): Collection
    {
        return $this->userRepository->getActiveUsers();
    }

    public function getInactiveUsers(): Collection
    {
        return $this->userRepository->getInactiveUsers();
    }

    public function getPendingUsers(): Collection
    {
        return $this->userRepository->getPendingUsers();
    }

    public function updateUserStatus(int $id, UserStatus $status): ?User
    {
        $user = $this->userRepository->findById($id);
        if (!$user) {
            return null;
        }
        return $this->userRepository->updateStatus($user, $status);
    }

    public function activateUser(int $id): ?User
    {
        return $this->updateUserStatus($id, UserStatus::ACTIVE);
    }

    public function deactivateUser(int $id): ?User
    {
        return $this->updateUserStatus($id, UserStatus::INACTIVE);
    }
}



