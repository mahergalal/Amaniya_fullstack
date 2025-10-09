<?php

namespace App\Application\Services;

use App\Application\Interfaces\UserServiceInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Models\User;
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

    public function getUsersPaginated(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        // Build base query with optional filters
        /** @var Builder $query */
        $query = User::query()->with(['workerProfile', 'company']);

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

        return $query->paginate($perPage);
    }

    public function getUserById(int $id): ?User
    {
        return $this->userRepository->findById($id);
    }

    public function createUser(array $data): User
    {
        $user = $this->userRepository->create($data);
        if (!empty($data['role'])) {
            $user->syncRoles([$data['role']]);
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

    public function getWorkers(): Collection
    {
        return $this->userRepository->getWorkers();
    }
}



