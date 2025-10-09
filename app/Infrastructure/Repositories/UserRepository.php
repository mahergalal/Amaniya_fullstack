<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Repositories\UserRepositoryInterface;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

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
     * Get company admins (users with company_admin role).
     */
    public function getCompanyAdmins(): Collection
    {
        return User::role('company_admin')
            ->with('company')
            ->get();
    }
}
