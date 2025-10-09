<?php

namespace App\Domain\Repositories;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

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
     * Get company admins (users with company_admin role).
     */
    public function getCompanyAdmins(): Collection;
}
