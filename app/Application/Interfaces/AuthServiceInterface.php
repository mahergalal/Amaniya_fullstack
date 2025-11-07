<?php

namespace App\Application\Interfaces;

use App\Models\User;
use App\Application\DTOs\RegisterUserDTO;
use App\Application\DTOs\MultiStepRegisterUserDTO;
use App\Application\DTOs\LoginUserDTO;
use App\Application\DTOs\CreateHRUserDTO;
use App\Application\DTOs\UpdateHRUserDTO;

/**
 * Authentication Service Interface
 * 
 * Defines the contract for authentication operations.
 */
interface AuthServiceInterface
{
    /**
     * Register a new user.
     */
    public function register(RegisterUserDTO $dto): array;

    /**
     * Multi-step registration for workers with complete profile.
     */
    public function multiStepRegister(MultiStepRegisterUserDTO $dto): array;

    /**
     * Login a user.
     */
    public function login(LoginUserDTO $dto): array;

    /**
     * Logout a user.
     */
    public function logout(User $user): bool;

    /**
     * Refresh user token.
     */
    public function refreshToken(User $user): string;

    /**
     * Get authenticated user with profile.
     */
    public function getAuthenticatedUser(User $user): array;

    /**
     * Change the authenticated user's password.
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword): bool;

    /**
     * Permanently delete the authenticated user's account.
     */
    public function deleteAccount(User $user, string $password, ?string $reason = null, ?string $feedback = null): bool;

    /**
     * Create HR user for a company.
     */
    public function createHRUser(CreateHRUserDTO $dto): User;
    public function updateHRUser(int $hrUserId, UpdateHRUserDTO $dto): User;
    public function deleteHRUser(int $hrUserId): bool;
}
