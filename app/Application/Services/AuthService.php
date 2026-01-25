<?php

namespace App\Application\Services;

use App\Application\Interfaces\AuthServiceInterface;
use App\Application\DTOs\RegisterUserDTO;
use App\Application\DTOs\MultiStepRegisterUserDTO;
use App\Application\DTOs\LoginUserDTO;
use App\Application\DTOs\CreateHRUserDTO;
use App\Application\DTOs\UpdateHRUserDTO;
use App\Models\User;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Domain\Entities\Company;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * Authentication Service
 * 
 * Handles user authentication business logic.
 */
class AuthService implements AuthServiceInterface
{
    /**
     * Register a new user.
     */
    public function register(RegisterUserDTO $dto): array
    {
        return DB::transaction(function () use ($dto) {
            // Prepare user data
            $userData = [
                'name' => $dto->name,
                'email' => $dto->email,
                'password' => Hash::make($dto->password),
                'role' => $dto->role,
            ];

            // For company admins, set status to active and create company
            if ($dto->role === UserRole::COMPANY_ADMIN->value) {
                $userData['status'] = UserStatus::ACTIVE;
                
                // Create user first
                $user = User::create($userData);
                
                // Assign role to user
                $user->assignRole($dto->role);
                
                // Create company for the user
                $company = Company::create([
                    'user_id' => $user->id,
                    'name' => $dto->name . ' Company', // Use user's name as company name
                    'industry' => 'Not Specified',
                    'size' => null,
                    'location' => null,
                    'description' => null,
                ]);
                
                // Update user with company_id
                $user->update(['company_id' => $company->id]);
                
                // Refresh user to get updated data
                $user = $user->fresh();
            } else {
                // For other roles (like workers), create user normally
                $user = User::create($userData);
                
                // Assign role to user
                $user->assignRole($dto->role);

                // Create minimal worker profile for workers so /worker/me/* endpoints work
                if ($dto->role === UserRole::WORKER->value) {
                    $nameParts = explode(' ', $dto->name, 2);
                    $user->workerProfile()->create([
                        'first_name' => $nameParts[0] ?? '',
                        'last_name' => $nameParts[1] ?? '',
                        'show_to_companies' => false,
                    ]);
                }
            }

            $token = JWTAuth::fromUser($user);

            return [
                'user' => $user,
                'token' => $token,
            ];
        });
    }

    /**
     * Multi-step registration for workers with complete profile.
     */
    public function multiStepRegister(MultiStepRegisterUserDTO $dto): array
    {
        // Create user with phone number information
        $userData = $dto->toUserArray();
        
        // Check if this is from Google OAuth
        $googleOAuthData = session('google_oauth_data');
        if ($googleOAuthData) {
            // Link Google account to user
            $userData['google_id'] = $googleOAuthData['google_id'] ?? null;
            $userData['avatar'] = $googleOAuthData['avatar'] ?? null;
            $userData['email_verified_at'] = now(); // Google users are verified
            // Generate random password for Google OAuth users
            $userData['password'] = Hash::make(Str::random(32));
            // Clear session data
            session()->forget('google_oauth_data');
        } else {
            // Hash the password for regular registration
            if (isset($userData['password']) && $userData['password']) {
                $userData['password'] = Hash::make($userData['password']);
            }
        }
        
        $user = User::create($userData);

        // Assign role to user
        $user->assignRole($dto->role);

        // Create worker profile with complete information
        $profileData = $dto->toWorkerProfileArray();
        
        // Validate and correct profession spelling if provided
        if (isset($profileData['profession']) && !empty($profileData['profession'])) {
            try {
                $professionValidationService = app(\App\Application\Services\ProfessionValidationService::class);
                $validation = $professionValidationService->validateProfession($profileData['profession']);
                
                // If spelling correction is available, use the corrected spelling
                if ($validation['corrected'] && $validation['corrected'] !== $profileData['profession']) {
                    \Log::info('Profession spelling corrected during registration', [
                        'original' => $profileData['profession'],
                        'corrected' => $validation['corrected']
                    ]);
                    $profileData['profession'] = $validation['corrected'];
                }
                
                // If it's not a profession, log it but still allow registration
                if (!$validation['is_profession']) {
                    \Log::warning('Non-profession entered during registration', [
                        'input' => $profileData['profession'],
                        'message' => $validation['message'] ?? 'Not recognized as a profession'
                    ]);
                    // Still allow registration, but log for review
                }
                
                // Classify profession type if column exists
                if (\Schema::hasColumn('worker_profiles', 'profession_type')) {
                    $professionClassificationService = app(\App\Application\Services\ProfessionClassificationService::class);
                    $profileData['profession_type'] = $professionClassificationService->classifyProfession($profileData['profession']);
                }
            } catch (\Exception $e) {
                // Log the error but don't fail registration
                \Log::warning('Failed to validate/correct profession during registration', [
                    'profession' => $profileData['profession'],
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                // Continue with original profession if validation fails
            }
        }
        
        $user->workerProfile()->create($profileData);

        // Handle profile photo upload if provided
        if ($dto->getProfilePhoto()) {
            $profilePhoto = $dto->getProfilePhoto();
            $filename = 'profile_photos/' . $user->id . '_' . time() . '.' . $profilePhoto->getClientOriginalExtension();
            $path = $profilePhoto->storeAs('public', $filename);
            
            // Update the worker profile with the photo path
            $user->workerProfile()->update([
                'profile_photo_path' => $filename
            ]);
        }

        $token = JWTAuth::fromUser($user);

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Login a user.
     */
    public function login(LoginUserDTO $dto): array
    {
        $user = Auth::user();
        $token = JWTAuth::fromUser($user);

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Logout a user.
     */
    public function logout(User $user): bool
    {
        JWTAuth::invalidate(JWTAuth::getToken());
        return true;
    }

    /**
     * Refresh user token.
     */
    public function refreshToken(User $user): string
    {
        return JWTAuth::refresh(JWTAuth::getToken());
    }

    /**
     * Create HR user for a company.
     */
    public function createHRUser(CreateHRUserDTO $dto): User
    {
        $user = User::create([
            'name' => $dto->name,
            'email' => $dto->email,
            'password' => Hash::make($dto->password),
            'role' => $dto->role,
            'company_id' => $dto->companyId,
        ]);

        // Assign HR Company role to user
        $user->assignRole($dto->role);

        return $user;
    }

    /**
     * Update HR user.
     */
    public function updateHRUser(int $hrUserId, UpdateHRUserDTO $dto): User
    {
        $hrUser = User::findOrFail($hrUserId);

        $updateData = [];
        
        if ($dto->name !== null) {
            $updateData['name'] = $dto->name;
        }
        
        if ($dto->email !== null) {
            $updateData['email'] = $dto->email;
        }
        
        if ($dto->password !== null) {
            $updateData['password'] = Hash::make($dto->password);
        }

        $hrUser->update($updateData);

        return $hrUser->fresh();
    }

    /**
     * Delete HR user.
     */
    public function deleteHRUser(int $hrUserId): bool
    {
        $hrUser = User::findOrFail($hrUserId);
        
        // Remove the role before deleting
        $hrUser->syncRoles([]);
        
        return $hrUser->delete();
    }

    /**
     * Change the authenticated user's password.
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword): bool
    {
        if (!Hash::check($currentPassword, $user->getAuthPassword())) {
            return false;
        }

        $user->forceFill([
            'password' => $newPassword,
            'remember_token' => Str::random(60),
        ])->save();

        return true;
    }

    /**
     * Permanently delete the authenticated user's account.
     */
    public function deleteAccount(User $user, string $password, ?string $reason = null, ?string $feedback = null): bool
    {
        if (!Hash::check($password, $user->getAuthPassword())) {
            return false;
        }

        return DB::transaction(function () use ($user, $reason, $feedback) {
            $user->load(['workerProfile', 'company']);

            if ($reason || $feedback) {
                Log::info('Account deletion requested', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'role' => $user->role,
                    'reason' => $reason,
                    'feedback' => $feedback,
                ]);
            }

            // Remove uploaded assets for workers
            if ($user->workerProfile) {
                $profile = $user->workerProfile;
                $filesToDelete = array_filter([
                    $profile->profile_photo_path,
                    $profile->cover_photo_path,
                    $profile->cv_path,
                ]);

                foreach ($filesToDelete as $path) {
                    try {
                        Storage::disk('public')->delete($path);
                    } catch (Throwable $exception) {
                        Log::warning('Failed to delete worker asset during account deletion', [
                            'user_id' => $user->id,
                            'path' => $path,
                            'error' => $exception->getMessage(),
                        ]);
                    }
                }
            }

            // Remove uploaded assets for companies
            if ($user->company) {
                $company = $user->company;
                $filesToDelete = array_filter([
                    $company->logo_path,
                    $company->cover_photo_path,
                ]);

                foreach ($filesToDelete as $path) {
                    try {
                        Storage::disk('public')->delete($path);
                    } catch (Throwable $exception) {
                        Log::warning('Failed to delete company asset during account deletion', [
                            'user_id' => $user->id,
                            'path' => $path,
                            'error' => $exception->getMessage(),
                        ]);
                    }
                }
            }

            // Detach roles and permissions before deletion
            $user->syncRoles([]);
            $user->permissions()->detach();

            try {
                $token = JWTAuth::getToken();
                if ($token) {
                    JWTAuth::invalidate($token);
                }
            } catch (Throwable $exception) {
                Log::debug('Token invalidation failed during account deletion', [
                    'user_id' => $user->id,
                    'error' => $exception->getMessage(),
                ]);
            }

            return (bool) $user->delete();
        });
    }

    /**
     * Get authenticated user with profile.
     */
    public function getAuthenticatedUser(User $user): array
    {
        $profileType = $user->role;
        $profileCompleteness = null;
        $profile = null;

        // Load user with all necessary relationships
        $user->load(['workerProfile', 'company', 'permissions']);

        if ($user->role === 'worker' && $user->workerProfile) {
            $profile = $user->workerProfile;
            $profileCompleteness = $this->calculateWorkerProfileCompleteness($profile);
        } elseif ($user->role === 'company_admin' && $user->company) {
            $profile = $user->company;
            $profileCompleteness = $this->calculateCompanyProfileCompleteness($profile);
        }

        // Get user permissions as array of strings in resource:action format
        $permissions = $user->getAllPermissions()->map(function ($permission) {
            return $permission->resource . ':' . $permission->action;
        })->toArray();

        return [
            'user' => $user,
            'profile_type' => $profileType,
            'profile_completeness' => $profileCompleteness,
            'profile' => $profile,
            'permissions' => $permissions,
        ];
    }

    /**
     * Calculate worker profile completeness.
     */
    private function calculateWorkerProfileCompleteness($profile): int
    {
        $fields = [
            // Personal Information (from WorkerProfile model)
            'first_name' => !empty($profile->first_name),
            'last_name' => !empty($profile->last_name),
            'birth_date' => !empty($profile->birth_date),
            'country_of_residence' => !empty($profile->country_of_residence),
            'gender' => !empty($profile->gender),
            'phone_number' => !empty($profile->phone_number),
            'nationality' => !empty($profile->nationality),
            
            // Education
            'education_records' => !empty($profile->education_records),
            'education' => !empty($profile->education), // Legacy field
            
            // Work Experience
            'work_experiences' => !empty($profile->work_experiences),
            'experience' => $profile->experience !== null, // Legacy field
            
            // Job Preferences
            'desired_professional_level' => !empty($profile->desired_professional_level),
            'desired_job_titles' => !empty($profile->desired_job_titles),
            'desired_countries' => !empty($profile->desired_countries),
            
            // Skills and Additional Info
            'skills' => !empty($profile->skills),
            'interests' => !empty($profile->interests),
            'cv' => !empty($profile->cv_path),
            'profile_photo' => !empty($profile->profile_photo_path),
        ];

        $completedFields = array_filter($fields);
        return round((count($completedFields) / count($fields)) * 100);
    }

    /**
     * Calculate company profile completeness.
     */
    private function calculateCompanyProfileCompleteness($profile): int
    {
        $fields = [
            'name' => !empty($profile->name),
            'industry' => !empty($profile->industry),
            'size' => !empty($profile->size),
            'location' => !empty($profile->location),
            'description' => !empty($profile->description),
            'logo' => !empty($profile->logo_path),
            'cover_photo' => !empty($profile->cover_photo_path),
        ];

        $completedFields = array_filter($fields);
        return round((count($completedFields) / count($fields)) * 100);
    }
}
