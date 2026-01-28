<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Traits\HasApiResponse;
use App\Application\Interfaces\AuthServiceInterface;
use App\Models\User;
use App\Enums\UserStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * Google OAuth Authentication Controller
 * 
 * Handles Google OAuth authentication flow for login and registration.
 * Integrates with the existing JWT authentication system.
 */
class GoogleAuthController extends Controller
{
    use HasApiResponse;

    public function __construct(
        private readonly AuthServiceInterface $authService
    ) {}

    /**
     * Redirect to Google OAuth provider.
     * 
     * @OA\Get(
     *     path="/api/v1/auth/google",
     *     tags={"Authentication"},
     *     summary="Redirect to Google OAuth",
     *     description="Redirects user to Google OAuth consent screen",
     *     @OA\Parameter(
     *         name="role",
     *         in="query",
     *         description="User role for registration (worker or company_admin)",
     *         required=false,
     *         @OA\Schema(type="string", enum={"worker", "company_admin"})
     *     ),
     *     @OA\Response(
     *         response=302,
     *         description="Redirect to Google OAuth consent screen"
     *     )
     * )
     */
    public function redirect(Request $request): \Illuminate\Http\RedirectResponse
    {
        $role = $request->query('role', 'worker'); // Default to worker
        
        // Validate role
        if (!in_array($role, ['worker', 'company_admin'])) {
            $role = 'worker';
        }

        // Check if this is from multi-step registration
        $fromMultiStep = $request->query('from_multi_step', false);

        // Store the intended role and source in the session for later use
        session([
            'google_oauth_role' => $role,
            'google_oauth_from_multi_step' => $fromMultiStep
        ]);

        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    /**
     * Handle Google OAuth callback.
     * 
     * @OA\Get(
     *     path="/api/v1/auth/google/callback",
     *     tags={"Authentication"},
     *     summary="Handle Google OAuth callback",
     *     description="Processes Google OAuth callback and creates/authenticates user",
     *     @OA\Response(
     *         response=200,
     *         description="Authentication successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="user", ref="#/components/schemas/User"),
     *                 @OA\Property(property="token", type="string", example="1|abc123..."),
     *                 @OA\Property(property="token_type", type="string", example="Bearer"),
     *                 @OA\Property(property="expires_in", type="integer", example=86400),
     *                 @OA\Property(property="is_new_user", type="boolean", example=true)
     *             ),
     *             @OA\Property(property="message", type="string", example="Login successful")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Registration successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="user", ref="#/components/schemas/User"),
     *                 @OA\Property(property="token", type="string", example="1|abc123..."),
     *                 @OA\Property(property="token_type", type="string", example="Bearer"),
     *                 @OA\Property(property="expires_in", type="integer", example=86400),
     *                 @OA\Property(property="is_new_user", type="boolean", example=true)
     *             ),
     *             @OA\Property(property="message", type="string", example="Registration successful")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Authentication failed",
     *         @OA\JsonContent(
     *             @OA\Property(property="errors", type="array", @OA\Items(ref="#/components/schemas/response.Error")),
     *             @OA\Property(property="message", type="string", example="Authentication failed")
     *         )
     *     )
     * )
     */
    public function callback(Request $request)
    {
        try {
            // Check if there's an error from Google
            if ($request->has('error')) {
                $errorMessage = $request->get('error_description', $request->get('error'));
                $frontendUrl = config('app.frontend_url');
                return redirect($frontendUrl . '/auth/login?error=' . urlencode($errorMessage));
            }
            
            // Check if we have the required OAuth code parameter
            if (!$request->has('code')) {
                \Log::error('Google OAuth callback missing code parameter', [
                    'request_params' => $request->all(),
                    'request_uri' => $request->fullUrl()
                ]);
                
                $frontendUrl = config('app.frontend_url');
                return redirect($frontendUrl . '/auth/login?error=' . urlencode('Missing OAuth authorization code. Please try again.'));
            }
            
            $googleUser = Socialite::driver('google')->user();
            
            if (!$googleUser || !$googleUser->getEmail()) {
                \Log::error('Google OAuth callback - invalid user data', [
                    'has_google_user' => !!$googleUser,
                    'has_email' => $googleUser ? !!$googleUser->getEmail() : false
                ]);
                
                $frontendUrl = config('app.frontend_url');
                return redirect($frontendUrl . '/auth/login?error=' . urlencode('Invalid OAuth response from Google. Please try again.'));
            }

            // Get the intended role and source from session
            $role = session('google_oauth_role', 'worker');
            $fromMultiStep = session('google_oauth_from_multi_step', false);
            session()->forget(['google_oauth_role', 'google_oauth_from_multi_step']);

            // Check if user already exists
            $user = User::where('email', $googleUser->getEmail())->first();

            $isNewUser = false;

            if ($user) {
                // Existing user - check if this is from multi-step registration
                if ($fromMultiStep) {
                    // If from multi-step and user exists, redirect to login
                    $frontendUrl = config('app.frontend_url');
                    return redirect($frontendUrl . '/auth/login?error=' . urlencode('An account with this email already exists. Please login instead.'));
                }

                // Check if user can access system (active status)
                if (!$user->canAccessSystem()) {
                    // If the only issue is PENDING status, auto-activate on successful Google login
                    if ($user->status === UserStatus::PENDING) {
                        $user->activate();
                    } else {
                        $statusMessage = match($user->status) {
                            UserStatus::INACTIVE => 'Your account has been deactivated. Please contact support.',
                            default => 'Your account is not active. Please contact support.'
                        };

                        $frontendUrl = config('app.frontend_url');
                        return redirect($frontendUrl . '/auth/login?error=' . urlencode($statusMessage));
                    }
                }

                // Existing user - update Google ID if not set
                if (!$user->google_id) {
                    $user->update(['google_id' => $googleUser->getId()]);
                }
                
                // Update avatar if available
                if ($googleUser->getAvatar() && !$user->avatar) {
                    $user->update(['avatar' => $googleUser->getAvatar()]);
                }
            } else {
                // New user
                $isNewUser = true;

                // If from multi-step registration, redirect to form with pre-filled data
                if ($fromMultiStep) {
                    $googleName = $googleUser->getName() ?: $googleUser->getNickname() ?: '';
                    $nameParts = explode(' ', $googleName, 2);
                    $firstName = $nameParts[0] ?? '';
                    $lastName = $nameParts[1] ?? '';

                    // Store Google data in session for multi-step registration
                    session([
                        'google_oauth_data' => [
                            'email' => $googleUser->getEmail(),
                            'first_name' => $firstName,
                            'last_name' => $lastName,
                            'google_id' => $googleUser->getId(),
                            'avatar' => $googleUser->getAvatar(),
                            'role' => $role
                        ]
                    ]);

                    // Redirect to multi-step registration with pre-filled data
                    $frontendUrl = config('app.frontend_url');
                    $redirectUrl = $frontendUrl . '/auth/register/step-by-step?google=1&email=' . urlencode($googleUser->getEmail()) . 
                                   '&first_name=' . urlencode($firstName) . 
                                   '&last_name=' . urlencode($lastName);
                    
                    return redirect($redirectUrl);
                }

                // Not from multi-step - create user normally
                $googleName = $googleUser->getName() ?: $googleUser->getNickname();
                $user = User::create([
                    'name' => $googleName,
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                    'password' => Hash::make(Str::random(32)), // Random password for OAuth users
                    'email_verified_at' => now(), // Google users are considered verified
                    'role' => $role,
                    'status' => UserStatus::ACTIVE,
                ]);

                // Assign role
                $user->assignRole($role);

                // Create worker_profile for workers or Company for company_admin so dashboards work
                if ($role === 'worker') {
                    $nameParts = explode(' ', $googleName ?? '', 2);
                    $user->workerProfile()->create([
                        'first_name' => $nameParts[0] ?? '',
                        'last_name' => $nameParts[1] ?? '',
                        'show_to_companies' => false,
                    ]);
                } elseif ($role === 'company_admin') {
                    $company = \App\Domain\Entities\Company::create([
                        'user_id' => $user->id,
                        'name' => ($googleName ?? 'Company') . ' Company',
                        'industry' => 'Not Specified',
                        'size' => null,
                        'location' => null,
                        'description' => null,
                    ]);
                    $user->update(['company_id' => $company->id]);
                }
            }

            // Generate JWT token
            $token = JWTAuth::fromUser($user);

            $data = [
                'user' => new UserResource($user),
                'token' => $token,
                'token_type' => 'Bearer',
                'expires_in' => config('jwt.ttl') * 60,
                'is_new_user' => $isNewUser,
            ];

            $message = $isNewUser ? 'Registration successful' : 'Login successful';
            $statusCode = $isNewUser ? 201 : 200;

            // Redirect to frontend OAuth callback page with token
            $frontendUrl = config('app.frontend_url');
            $redirectUrl = $frontendUrl . '/auth/oauth/callback?token=' . urlencode($token) . '&success=true';
            
            return redirect($redirectUrl);

        } catch (\Exception $e) {
            // Log the full error for debugging
            \Log::error('Google OAuth callback error', [
                'message' => $e->getMessage(),
                'code' => $e->getCode(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'request_params' => $request->all()
            ]);
            
            $errorMessage = $e->getMessage() ?: 'Unknown error occurred during OAuth authentication';
            
            // Redirect to frontend with error
            $frontendUrl = config('app.frontend_url');
            return redirect($frontendUrl . '/auth/login?error=' . urlencode($errorMessage));
        }
    }

    /**
     * Link Google account to existing user.
     * 
     * @OA\Post(
     *     path="/api/v1/auth/google/link",
     *     tags={"Authentication"},
     *     summary="Link Google account to existing user",
     *     description="Links a Google account to an existing authenticated user",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Google account linked successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="user", ref="#/components/schemas/User")
     *             ),
     *             @OA\Property(property="message", type="string", example="Google account linked successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="errors", type="array", @OA\Items(ref="#/components/schemas/response.Error")),
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Link failed",
     *         @OA\JsonContent(
     *             @OA\Property(property="errors", type="array", @OA\Items(ref="#/components/schemas/response.Error")),
     *             @OA\Property(property="message", type="string", example="Link failed")
     *         )
     *     )
     * )
     */
    public function link(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return $this->unauthorized('Unauthenticated');
            }

            // Check if user already has Google account linked
            if ($user->google_id) {
                return $this->singleError(
                    'Google account already linked to this user',
                    'ALREADY_LINKED',
                    'Link failed',
                    422
                );
            }

            $googleUser = Socialite::driver('google')->user();
            
            if (!$googleUser || !$googleUser->getEmail()) {
                return $this->singleError(
                    'Invalid OAuth response from Google',
                    'OAUTH_ERROR',
                    'Link failed',
                    422
                );
            }

            // Check if Google account is already linked to another user
            $existingUser = User::where('google_id', $googleUser->getId())->first();
            if ($existingUser) {
                return $this->singleError(
                    'Google account is already linked to another user',
                    'ACCOUNT_ALREADY_LINKED',
                    'Link failed',
                    422
                );
            }

            // Link the Google account
            $user->update([
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar() ?: $user->avatar,
            ]);

            $data = ['user' => new UserResource($user)];
            return $this->success($data, 'Google account linked successfully');

        } catch (\Exception $e) {
            return $this->serverError(
                'OAuth linking error: ' . $e->getMessage(),
                'Link failed'
            );
        }
    }

    /**
     * Unlink Google account from user.
     * 
     * @OA\Delete(
     *     path="/api/v1/auth/google/unlink",
     *     tags={"Authentication"},
     *     summary="Unlink Google account from user",
     *     description="Removes Google account link from authenticated user",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Google account unlinked successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Google account unlinked successfully"),
     *             @OA\Property(property="user", ref="#/components/schemas/User")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Unlink failed",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unlink failed"),
     *             @OA\Property(property="error", type="string", example="No Google account linked")
     *         )
     *     )
     * )
     */
    public function unlink(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return $this->unauthorized('Unauthenticated');
            }

            // Check if user has Google account linked
            if (!$user->google_id) {
                return $this->singleError(
                    'No Google account linked to this user',
                    'NO_ACCOUNT_LINKED',
                    'Unlink failed',
                    422
                );
            }

            // Check if user has a password set (to ensure they can still login)
            if (!$user->password) {
                return $this->singleError(
                    'Cannot unlink Google account. Please set a password first.',
                    'PASSWORD_REQUIRED',
                    'Unlink failed',
                    422
                );
            }

            // Unlink the Google account
            $user->update([
                'google_id' => null,
            ]);

            $data = ['user' => new UserResource($user)];
            return $this->success($data, 'Google account unlinked successfully');

        } catch (\Exception $e) {
            return $this->serverError(
                'Unlinking error: ' . $e->getMessage(),
                'Unlink failed'
            );
        }
    }
}
