<?php

namespace App\Application\Interfaces;

use App\Models\User;
use App\Enums\UserStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * User Service Interface
 *
 * Defines high-level operations for managing users.
 */
interface UserServiceInterface
{
    /**
     * Get paginated users with optional filters.
     *
     * Supported filters: search (name/email), role, sort_by, sort_direction.
     */
    public function getUsersPaginated(array $filters, int $perPage = 15, int $page = 1): LengthAwarePaginator;

    /** Get a user by ID. */
    public function getUserById(int $id): ?User;

    /** Create a new user. */
    public function createUser(array $data): User;

    /** Update an existing user. */
    public function updateUser(int $id, array $data): ?User;

    /** Delete a user by ID. */
    public function deleteUser(int $id): bool;

    /** List company admin users. */
    public function getCompanyAdmins(): Collection;

    /** List company admin users with pagination. */
    public function getCompanyAdminsPaginated(array $filters = [], int $perPage = 15, int $page = 1): LengthAwarePaginator;

    /** List worker users. */
    public function getWorkers(): Collection;

    /** List worker users with pagination. */
    public function getWorkersPaginated(array $filters = [], int $perPage = 15, int $page = 1): LengthAwarePaginator;

    /** Get users by status. */
    public function getUsersByStatus(UserStatus $status): Collection;

    /** Get active users. */
    public function getActiveUsers(): Collection;

    /** Get inactive users. */
    public function getInactiveUsers(): Collection;

    /** Get pending users. */
    public function getPendingUsers(): Collection;

    /** Update user status. */
    public function updateUserStatus(int $id, UserStatus $status): ?User;

    /** Activate user account. */
    public function activateUser(int $id): ?User;

    /** Deactivate user account. */
    public function deactivateUser(int $id): ?User;
}



