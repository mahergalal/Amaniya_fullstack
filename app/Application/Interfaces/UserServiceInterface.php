<?php

namespace App\Application\Interfaces;

use App\Models\User;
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
    public function getUsersPaginated(array $filters, int $perPage = 15): LengthAwarePaginator;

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

    /** List worker users. */
    public function getWorkers(): Collection;
}



