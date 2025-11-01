<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Repositories\UserRepositoryInterface;
use App\Models\User;
use App\Enums\UserStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * User Repository Implementation
 * 
 * Concrete implementation of UserRepositoryInterface using Eloquent ORM.
 * This class handles all user-related database operations.
 */
class UserRepository implements UserRepositoryInterface
{
    /**
     * Find a user by ID.
     */
    public function findById(int $id): ?User
    {
        return User::find($id);
    }

    /**
     * Find a user by email.
     */
    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    /**
     * Get all users.
     */
    public function getAll(): Collection
    {
        return User::all();
    }

    /**
     * Get users by role.
     */
    public function getByRole(string $role): Collection
    {
        return User::role($role)->get();
    }

    /**
     * Create a new user.
     */
    public function create(array $data): User
    {
        return User::create($data);
    }

    /**
     * Update a user.
     */
    public function update(User $user, array $data): User
    {
        $user->update($data);
        return $user->fresh();
    }

    /**
     * Delete a user.
     */
    public function delete(User $user): bool
    {
        return $user->delete();
    }

    /**
     * Check if email exists.
     */
    public function emailExists(string $email): bool
    {
        return User::where('email', $email)->exists();
    }

    /**
     * Get users with their profiles loaded.
     */
    public function getAllWithProfiles(): Collection
    {
        return User::with(['workerProfile', 'company'])->get();
    }

    /**
     * Get workers (users with worker role).
     */
    public function getWorkers(): Collection
    {
        return User::role('worker')
            ->with('workerProfile')
            ->get();
    }

    /**
     * Get workers with pagination (users with worker role).
     */
    public function getWorkersPaginated(array $filters = [], int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        /** @var Builder $query */
        $query = User::role('worker')->with('workerProfile');

        // Apply search filter
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Apply sorting
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortDirection = strtolower($filters['sort_direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortDirection);

        return $query->distinct()->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Get company admins (users with company_admin role).
     */
    public function getCompanyAdmins(): Collection
    {
        return User::role('company_admin')
            ->with('company')
            ->get();
    }

    /**
     * Get company admins with pagination (users with company_admin role).
     */
    public function getCompanyAdminsPaginated(array $filters = [], int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        /** @var Builder $query */
        $query = User::role('company_admin')->with('company');

        // Apply search filter
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Apply sorting
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortDirection = strtolower($filters['sort_direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortDirection);

        return $query->distinct()->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Get users by status.
     */
    public function getByStatus(UserStatus $status): Collection
    {
        return User::where('status', $status)->get();
    }

    /**
     * Get active users.
     */
    public function getActiveUsers(): Collection
    {
        return $this->getByStatus(UserStatus::ACTIVE);
    }

    /**
     * Get inactive users.
     */
    public function getInactiveUsers(): Collection
    {
        return $this->getByStatus(UserStatus::INACTIVE);
    }

    /**
     * Get pending users.
     */
    public function getPendingUsers(): Collection
    {
        return $this->getByStatus(UserStatus::PENDING);
    }

    /**
     * Update user status.
     */
    public function updateStatus(User $user, UserStatus $status): User
    {
        $user->update(['status' => $status]);
        return $user->fresh();
    }
}
