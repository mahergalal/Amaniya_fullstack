<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\User;
use App\Enums\UserStatus;

/**
 * Login Request
 * 
 * Handles validation for user authentication.
 * Includes rate limiting to prevent brute force attacks.
 */
class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Login is open to everyone
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:255'
            ],
            'password' => [
                'required',
                'string',
                'min:1'
            ],
            'remember' => [
                'sometimes',
                'boolean'
            ]
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Map rememberMe to remember for frontend compatibility
        if ($this->has('rememberMe')) {
            $this->merge([
                'remember' => $this->input('rememberMe')
            ]);
        }
    }

    /**
     * Attempt to authenticate the request's credentials.
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();
        $this->ensureAccountNotLocked();

        // Use the default guard for authentication since JWT guard doesn't support attempt()
        if (!Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            $this->handleFailedLogin();

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        // Check if the authenticated user has an active status
        $user = Auth::user();
        if ($user && !$user->canAccessSystem()) {
            // Log out the user immediately
            Auth::logout();
            
            RateLimiter::hit($this->throttleKey());
            
            // Log inactive account access attempt
            Log::channel('security')->warning('Inactive account login attempt', [
                'email' => $this->input('email'),
                'status' => $user->status->value ?? 'unknown',
                'ip' => $this->ip(),
                'user_agent' => $this->userAgent(),
                'timestamp' => now()->toISOString(),
            ]);

            $statusMessage = match($user->status) {
                UserStatus::INACTIVE => 'Your account has been deactivated. Please contact support.',
                UserStatus::PENDING => 'Your account is pending approval. Please wait for admin approval.',
                default => 'Your account is not active. Please contact support.'
            };

            throw ValidationException::withMessages([
                'email' => $statusMessage,
            ]);
        }

        // Successful login - clear rate limiters and log success
        RateLimiter::clear($this->throttleKey());
        $this->clearFailedAttempts();
        
        Log::channel('security')->info('Successful login', [
            'user_id' => $user->id,
            'email' => $user->email,
            'ip' => $this->ip(),
            'user_agent' => $this->userAgent(),
            'timestamp' => now()->toISOString(),
        ]);
    }
    
    /**
     * Handle failed login attempt.
     */
    protected function handleFailedLogin(): void
    {
        RateLimiter::hit($this->throttleKey());
        
        $lockKey = $this->accountLockKey();
        $attempts = (int) Cache::get($lockKey, 0);
        $attempts++;
        
        // Store failed attempts for 30 minutes
        Cache::put($lockKey, $attempts, now()->addMinutes(30));
        
        // Log failed login attempt
        Log::channel('security')->warning('Failed login attempt', [
            'email' => $this->input('email'),
            'attempts' => $attempts,
            'ip' => $this->ip(),
            'user_agent' => $this->userAgent(),
            'timestamp' => now()->toISOString(),
        ]);
        
        // Lock account after 5 failed attempts for 15 minutes
        if ($attempts >= 5) {
            Cache::put($this->accountLockKey() . '_locked', true, now()->addMinutes(15));
            
            Log::channel('security')->alert('Account locked due to failed login attempts', [
                'email' => $this->input('email'),
                'attempts' => $attempts,
                'ip' => $this->ip(),
                'user_agent' => $this->userAgent(),
                'locked_until' => now()->addMinutes(15)->toISOString(),
            ]);
        }
    }
    
    /**
     * Clear failed login attempts.
     */
    protected function clearFailedAttempts(): void
    {
        Cache::forget($this->accountLockKey());
        Cache::forget($this->accountLockKey() . '_locked');
    }
    
    /**
     * Ensure account is not locked.
     */
    protected function ensureAccountNotLocked(): void
    {
        $lockKey = $this->accountLockKey() . '_locked';
        
        if (Cache::has($lockKey)) {
            $remainingMinutes = ceil(Cache::get($lockKey, now())->diffInSeconds(now()) / 60);
            
            throw ValidationException::withMessages([
                'email' => "Account is temporarily locked due to multiple failed login attempts. Please try again in {$remainingMinutes} minutes or contact support.",
            ]);
        }
    }
    
    /**
     * Get the account lock cache key.
     */
    protected function accountLockKey(): string
    {
        return 'login_attempts:' . Str::lower($this->input('email'));
    }

    /**
     * Ensure the login request is not rate limited.
     */
    public function ensureIsNotRateLimited(): void
    {
        // Increased to 10 attempts per minute (was 5) for better UX
        if (!RateLimiter::tooManyAttempts($this->throttleKey(), 10)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->input('email')) . '|' . $this->ip());
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Please provide your email address.',
            'email.email' => 'Please provide a valid email address.',
            'password.required' => 'Please provide your password.',
        ];
    }

    /**
     * Get custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            'email' => 'email address',
            'password' => 'password',
        ];
    }
}
