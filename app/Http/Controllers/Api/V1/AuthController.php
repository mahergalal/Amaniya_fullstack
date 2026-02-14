<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\MultiStepRegisterRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\DeleteAccountRequest;
use App\Http\Resources\UserResource;
use App\Http\Traits\HasApiResponse;
use App\Application\Interfaces\AuthServiceInterface;
use App\Application\DTOs\RegisterUserDTO;
use App\Application\DTOs\MultiStepRegisterUserDTO;
use App\Application\DTOs\LoginUserDTO;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Tymon\JWTAuth\Facades\JWTAuth;
use App\Models\User;

/**
 * Authentication Controller
 * 
 * Handles user authentication operations including registration, login, and logout.
 * Follows clean architecture by delegating business logic to AuthService.
 */
class AuthController extends Controller
{
    use HasApiResponse;

    public function __construct(
        private readonly AuthServiceInterface $authService
    ) {}

    
    /**
     * Register a new user.
     * 
     * @OA\Post(
     *     path="/api/v1/auth/register",
     *     tags={"Authentication"},
     *     summary="Register a new user",
     *     description="Create a new user account with worker or company_admin role",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "email", "password", "password_confirmation", "role"},
     *             @OA\Property(property="name", type="string", example="John Doe"),
     *             @OA\Property(property="email", type="string", format="email", example="john@example.com"),
     *             @OA\Property(property="password", type="string", format="password", example="password123"),
     *             @OA\Property(property="password_confirmation", type="string", format="password", example="password123"),
     *             @OA\Property(property="role", type="string", enum={"worker", "company_admin"}, example="worker")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="User registered successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="user", ref="#/components/schemas/User"),
     *                 @OA\Property(property="token", type="string", example="1|abc123..."),
     *                 @OA\Property(property="token_type", type="string", example="Bearer"),
     *                 @OA\Property(property="expires_in", type="integer", example=86400)
     *             ),
     *             @OA\Property(property="message", type="string", example="User registered successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="errors", type="array", @OA\Items(ref="#/components/schemas/response.Error")),
     *             @OA\Property(property="message", type="string", example="Validation failed")
     *         )
     *     )
     * )
     * 
     * @param RegisterRequest $request
     * @return JsonResponse
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        try {
            $dto = RegisterUserDTO::fromArray($request->validated());
            $result = $this->authService->register($dto);

            $data = [
                'user' => new UserResource($result['user']),
                'token' => $result['token'],
                'token_type' => 'Bearer',
                'expires_in' => config('jwt.ttl') * 60, // Convert to seconds
            ];

            return $this->created($data, 'User registered successfully');

        } catch (\Exception $e) {
            return $this->serverError('Registration failed', $e->getMessage());
        }
    }

    /**
     * Check if an email is available for registration (not already taken).
     * Used for real-time validation on registration forms.
     *
     * @param Request $request expects query param: email
     * @return JsonResponse { "data": { "available": true|false } }
     */
    public function checkEmail(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = $request->query('email');
        $exists = User::where('email', $email)->exists();

        return $this->success([
            'available' => !$exists,
        ]);
    }

    /**
     * Multi-step registration for workers.
     * 
     * @OA\Post(
     *     path="/api/v1/auth/register/multi-step",
     *     tags={"Authentication"},
     *     summary="Multi-step worker registration",
     *     description="Create a new worker account with complete profile information in one step",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "email", "password", "password_confirmation", "highestEducation", "course", "specialization", "instituteLocation", "nationality", "currentCountry", "keyskills"},
     *             @OA\Property(property="name", type="string", example="John Doe"),
     *             @OA\Property(property="email", type="string", format="email", example="john@example.com"),
     *             @OA\Property(property="password", type="string", format="password", example="password123"),
     *             @OA\Property(property="password_confirmation", type="string", format="password", example="password123"),
     *             @OA\Property(property="highestEducation", type="string", enum={"basic", "masters", "doctorate"}, example="basic"),
     *             @OA\Property(property="course", type="string", example="Bachelor of Computer Science"),
     *             @OA\Property(property="specialization", type="string", example="Software Engineering"),
     *             @OA\Property(property="instituteLocation", type="string", example="United States"),
     *             @OA\Property(property="nationality", type="string", example="American"),
     *             @OA\Property(property="currentCountry", type="string", example="United States"),
     *             @OA\Property(property="keyskills", type="array", @OA\Items(type="string"), example={"PHP", "Laravel", "JavaScript"})
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="User registered successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="User registered successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="user", ref="#/components/schemas/User"),
     *                 @OA\Property(property="token", type="string", example="eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."),
     *                 @OA\Property(property="token_type", type="string", example="Bearer"),
     *                 @OA\Property(property="expires_in", type="integer", example=3600)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="errors", type="array", @OA\Items(ref="#/components/schemas/response.Error")),
     *             @OA\Property(property="message", type="string", example="Validation failed")
     *         )
     *     )
     * )
     * 
     * @param MultiStepRegisterRequest $request
     * @return JsonResponse
     */
    public function multiStepRegister(MultiStepRegisterRequest $request): JsonResponse
    {
        try {
            $dto = MultiStepRegisterUserDTO::fromArray($request->validated());
            $result = $this->authService->multiStepRegister($dto);

            $data = [
                'user' => new UserResource($result['user']),
                'token' => $result['token'],
                'token_type' => 'Bearer',
                'expires_in' => config('jwt.ttl') * 60, // Convert to seconds
            ];

            return $this->created($data, 'User registered successfully with complete profile');

        } catch (\Exception $e) {
            \Log::error('Multi-step registration failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'request_data' => $request->all()
            ]);
            return $this->serverError('Registration failed', $e->getMessage());
        }
    }

    /**
     * Login a user.
     *
     * @OA\Post(
     *     path="/api/v1/auth/login",
     *     tags={"Authentication"},
     *     summary="Login user",
     *     description="Authenticate user and return access token",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email", "password"},
     *             @OA\Property(property="email", type="string", format="email", example="john@example.com"),
     *             @OA\Property(property="password", type="string", format="password", example="password123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="user", ref="#/components/schemas/User"),
     *                 @OA\Property(property="token", type="string", example="1|abc123..."),
     *                 @OA\Property(property="token_type", type="string", example="Bearer"),
     *                 @OA\Property(property="expires_in", type="integer", example=86400)
     *             ),
     *             @OA\Property(property="message", type="string", example="Login successful")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Invalid credentials",
     *         @OA\JsonContent(
     *             @OA\Property(property="errors", type="array", @OA\Items(ref="#/components/schemas/response.Error")),
     *             @OA\Property(property="message", type="string", example="Invalid credentials or server error")
     *         )
     *     )
     * )
     *
     * @param LoginRequest $request
     * @return JsonResponse
     */
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            // The LoginRequest handles authentication
            $request->authenticate();

            $dto = LoginUserDTO::fromArray($request->validated());
            $result = $this->authService->login($dto);

            $data = [
                'user' => new UserResource($result['user']),
                'token' => $result['token'],
                'token_type' => 'Bearer',
                'expires_in' => config('jwt.ttl') * 60,
            ];

            return $this->success($data, 'Login successful');

        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationError($e->errors(), 'Login failed');

        } catch (\Exception $e) {
            return $this->unauthorized('Invalid credentials or server error');
        }
    }

    /**
     * Logout the authenticated user.
     *
     * @OA\Post(
     *     path="/api/v1/auth/logout",
     *     tags={"Authentication"},
     *     summary="Logout user",
     *     description="Revoke the user's access token",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Logout successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Logout successful")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="errors", type="array", @OA\Items(ref="#/components/schemas/response.Error")),
     *             @OA\Property(property="message", type="string", example="No authenticated user found")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return $this->unauthorized('No authenticated user found');
            }

            $this->authService->logout($user);

            return $this->success(null, 'Logout successful');

        } catch (\Exception $e) {
            return $this->serverError('Logout failed', $e->getMessage());
        }
    }

    /**
     * Get the authenticated user's profile.
     *
     * @OA\Get(
     *     path="/api/v1/auth/me",
     *     tags={"Authentication"},
     *     summary="Get authenticated user profile",
     *     description="Retrieve the authenticated user's comprehensive profile information with optional filtering",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="include",
     *         in="query",
     *         description="Comma-separated list of data to include (profile,permissions,statistics,applications,recommendations)",
     *         required=false,
     *         @OA\Schema(type="string", example="profile,permissions,statistics")
     *     ),
     *     @OA\Parameter(
     *         name="profile_sections",
     *         in="query",
     *         description="Comma-separated list of profile sections to include (personal,education,experience,preferences,skills)",
     *         required=false,
     *         @OA\Schema(type="string", example="personal,skills")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User profile retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="user", ref="#/components/schemas/User"),
     *             @OA\Property(property="profile_type", type="string", example="worker"),
     *             @OA\Property(property="profile_completeness", type="integer", example=85),
     *             @OA\Property(
     *                 property="permissions",
     *                 type="array",
     *                 @OA\Items(type="string", example="jobs:create"),
     *                 description="User permissions array as strings in resource:action format"
     *             ),
     *             @OA\Property(property="worker_profile", ref="#/components/schemas/WorkerProfile", description="Worker profile data (only for workers)"),
     *             @OA\Property(property="company_profile", ref="#/components/schemas/Company", description="Company profile data (only for company admins)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(@OA\Property(property="message", type="string", example="Unauthenticated"))
     *     )
     * )
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function me(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return $this->unauthorized('No authenticated user found');
            }

            // Parse include filters
            $include = $request->get('include', 'profile,permissions');
            $includeArray = array_map('trim', explode(',', $include));
            
            // Parse profile sections filter
            $profileSections = $request->get('profile_sections');
            $profileSectionsArray = $profileSections ? array_map('trim', explode(',', $profileSections)) : null;

            $result = $this->authService->getAuthenticatedUser($user, $includeArray, $profileSectionsArray);

            $response = [
                'user' => new UserResource($result['user']),
                'profile_type' => $result['profile_type'],
            ];

            // Include profile completeness if requested
            if (in_array('profile', $includeArray)) {
                $response['profile_completeness'] = $result['profile_completeness'] ?? null;
            }

            // Include permissions if requested
            if (in_array('permissions', $includeArray)) {
                $response['permissions'] = $result['permissions'] ?? [];
            }

            // Include profile data if available and requested
            if (in_array('profile', $includeArray) && $result['profile']) {
                if ($result['profile_type'] === 'worker') {
                    $response['worker_profile'] = new \App\Http\Resources\WorkerProfileResource($result['profile']);
                } elseif ($result['profile_type'] === 'company_admin') {
                    $response['company_profile'] = new \App\Http\Resources\CompanyResource($result['profile']);
                }
            }

            // Include statistics if requested
            if (in_array('statistics', $includeArray)) {
                $response['statistics'] = $result['statistics'] ?? [];
            }

            // Include applications if requested
            if (in_array('applications', $includeArray)) {
                $response['applications'] = $result['applications'] ?? [];
            }

            // Include recommendations if requested
            if (in_array('recommendations', $includeArray)) {
                $response['recommendations'] = $result['recommendations'] ?? [];
            }

            return $this->success($response, 'User profile retrieved successfully');

        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve user profile', $e->getMessage());
        }
    }

    /**
     * Refresh the user's authentication token.
     * 
     * This endpoint allows expired tokens to be refreshed as long as they are within
     * the refresh_ttl window (default: 2 weeks). This enables seamless token refresh
     * without requiring users to re-authenticate.
     *
     * @OA\Post(
     *     path="/api/v1/auth/refresh",
     *     tags={"Authentication"},
     *     summary="Refresh authentication token",
     *     description="Generate a new authentication token for the user. Allows expired tokens within refresh_ttl window.",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Token refreshed successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="token", type="string", example="eyJ0eXAiOiJKV1QiLCJhbGc..."),
     *                 @OA\Property(property="token_type", type="string", example="Bearer"),
     *                 @OA\Property(property="expires_in", type="integer", example=3600)
     *             ),
     *             @OA\Property(property="message", type="string", example="Token refreshed successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated or token refresh window expired",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Token refresh failed")
     *         )
     *     )
     * )
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function refresh(Request $request): JsonResponse
    {
        try {
            // Manually extract token from Authorization header
            // This allows expired tokens to be used for refresh (within refresh_ttl window)
            $authHeader = $request->header('Authorization');
            
            if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
                return $this->unauthorized('Token not provided');
            }

            // Extract token from "Bearer {token}" format
            $token = substr($authHeader, 7);
            
            if (empty($token)) {
                return $this->unauthorized('Token not provided');
            }

            // Set the token for JWTAuth (this doesn't validate expiration)
            JWTAuth::setToken($token);

            // Refresh the token (this works even if token is expired, as long as it's within refresh_ttl)
            // The refresh() method validates that the token is within the refresh_ttl window
            $newToken = JWTAuth::refresh($token);

            $data = [
                'token' => $newToken,
                'token_type' => 'Bearer',
                'expires_in' => config('jwt.ttl') * 60, // Convert minutes to seconds
            ];

            return $this->success($data, 'Token refreshed successfully');

        } catch (\Tymon\JWTAuth\Exceptions\TokenExpiredException $e) {
            // Token is expired and outside refresh_ttl window
            return $this->unauthorized('Token refresh window has expired. Please login again.');
        } catch (\Tymon\JWTAuth\Exceptions\TokenInvalidException $e) {
            // Token is invalid or malformed
            return $this->unauthorized('Invalid token provided.');
        } catch (\Tymon\JWTAuth\Exceptions\JWTException $e) {
            // General JWT exception
            return $this->unauthorized('Token refresh failed: ' . $e->getMessage());
        } catch (\Exception $e) {
            // Other exceptions
            return $this->serverError('Token refresh failed', $e->getMessage());
        }
    }

    /**
     * Update the authenticated user's password.
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (!$user) {
                return $this->unauthorized('No authenticated user found');
            }

            $validated = $request->validated();

            $updated = $this->authService->changePassword(
                $user,
                $validated['current_password'],
                $validated['new_password']
            );

            if (!$updated) {
                return $this->validationError([
                    'current_password' => ['The provided password does not match our records.'],
                ], 'Password change failed');
            }

            return $this->success(null, 'Password updated successfully');

        } catch (\Exception $e) {
            return $this->serverError('Failed to update password', $e->getMessage());
        }
    }

    /**
     * Delete the authenticated user's account.
     */
    public function deleteAccount(DeleteAccountRequest $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (!$user) {
                return $this->unauthorized('No authenticated user found');
            }

            $validated = $request->validated();

            $deleted = $this->authService->deleteAccount(
                $user,
                $validated['password'],
                $validated['reason'] ?? null,
                $validated['feedback'] ?? null
            );

            if (!$deleted) {
                return $this->validationError([
                    'password' => ['The provided password does not match our records.'],
                ], 'Account deletion failed');
            }

            return $this->success(null, 'Your account has been deleted.');

        } catch (\Exception $e) {
            return $this->serverError('Failed to delete account', $e->getMessage());
        }
    }
}
