<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SendPasswordOtpRequest;
use App\Http\Requests\Auth\ResetPasswordWithOtpRequest;
use App\Http\Traits\HasApiResponse;
use App\Mail\PasswordResetOtpMail;
use App\Models\User;
use App\Enums\UserStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    use HasApiResponse;

    private const OTP_EXPIRY_MINUTES = 15;

    public function sendOtp(SendPasswordOtpRequest $request): JsonResponse
    {
        $email = $request->input('email');
        $user = User::where('email', $email)->first();

        if (!$user) {
            // Soft response to avoid email enumeration.
            return $this->success(null, 'If an account exists for this email, an OTP has been sent.');
        }

        $otp = (string) random_int(100000, 999999);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($otp),
                'created_at' => now(),
            ]
        );

        Mail::to($email)->send(new PasswordResetOtpMail($user, $otp));

        return $this->success(null, 'We have emailed you a 6-digit verification code.');
    }

    public function resetPassword(ResetPasswordWithOtpRequest $request): JsonResponse
    {
        $email = $request->input('email');
        $otp = $request->input('otp');
        $password = $request->input('password');

        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (!$record) {
            return $this->validationError([
                'otp' => ['Invalid or expired verification code.'],
            ], 'Invalid verification code');
        }

        $createdAt = $record->created_at ? Carbon::parse($record->created_at) : null;
        if (!$createdAt || $createdAt->copy()->addMinutes(self::OTP_EXPIRY_MINUTES)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            return $this->validationError([
                'otp' => ['This verification code has expired. Please request a new one.'],
            ], 'Verification code expired');
        }

        if (!Hash::check($otp, $record->token)) {
            return $this->validationError([
                'otp' => ['Incorrect verification code.'],
            ], 'Incorrect verification code');
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            return $this->notFound('User');
        }

        // Ensure the user account is active after a successful password reset.
        // This helps users who were pending/locked to regain access without admin intervention.
        $user->forceFill([
            'password' => Hash::make($password),
            'remember_token' => Str::random(60),
            'status' => UserStatus::ACTIVE,
        ])->save();

        // Clear any login lock / failed-attempt counters for this email
        $lockKeyBase = 'login_attempts:' . Str::lower($email);
        Cache::forget($lockKeyBase);
        Cache::forget($lockKeyBase . '_locked');

        DB::table('password_reset_tokens')->where('email', $email)->delete();

        return $this->success(null, 'Your password has been updated successfully. You can now log in.');
    }
}


