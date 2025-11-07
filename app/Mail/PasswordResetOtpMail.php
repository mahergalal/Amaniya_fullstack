<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PasswordResetOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly string $otp
    ) {}

    public function build(): self
    {
        return $this->subject('Your Amaniya password reset code')
            ->markdown('emails.password-reset-otp', [
                'user' => $this->user,
                'otp' => $this->otp,
                'expiresInMinutes' => 15,
            ]);
    }
}


