<?php

namespace App\Domain\Repositories;

use App\Models\User;
use App\Enums\UserStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * User Repository Interface
 * 
 * Defines the contract for user data access operations.
 * This interface follows the Repository pattern to abstract data access logic.
 */
interface UserRepositoryInterface
{
    /**
     * Find a user by ID.
     */
    public function findById(int $id): ?User;

    /**
     * Find a user by email.
     */
    public function findByEmail(string $email): ?User;

    /**
     * Get all users.
     */
    public function getAll(): Collection;

    /**
     * Get users by role.
     */
    public function getByRole(string $role): Collection;

    /**
     * Create a new user.
     */
    public function create(array $data): User;

    /**
     * Update a user.
     */
    public function update(User $user, array $data): User;

    /**
     * Delete a user.
     */
    public function delete(User $user): bool;

    /**
     * Check if email exists.
     */
    public function emailExists(string $email): bool;

    /**
     * Get users with their profiles loaded.
     */
    public function getAllWithProfiles(): Collection;

    /**
     * Get workers (users with worker role).
     */
    public function getWorkers(): Collection;

    /**
     * Get workers with pagination (users with worker role).
     */
    public function getWorkersPaginated(array $filters = [], int $perPage = 15, int $page = 1): LengthAwarePaginator;

    /**
     * Get company admins (users with company_admin role).
     */
    public function getCompanyAdmins(): Collection;

    /**
     * Get company admins with pagination (users with company_admin role).
     */
    public function getCompanyAdminsPaginated(array $filters = [], int $perPage = 15, int $page = 1): LengthAwarePaginator;

    /**
     * Get users by status.
     */
    public function getByStatus(UserStatus $status): Collection;

    /**
     * Get active users.
     */
    public function getActiveUsers(): Collection;

    /**
     * Get inactive users.
     */
    public function getInactiveUsers(): Collection;

    /**
     * Get pending users.
     */
    public function getPendingUsers(): Collection;

    /**
     * Update user status.
     */
    public function updateStatus(User $user, UserStatus $status): User;
}
