<?php

namespace App\Listeners;

use App\Events\PasswordResetRequested;
use App\Mail\PasswordResetMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends the password reset email when a reset is requested.
 */
class SendPasswordResetEmail
{
    public function handle(PasswordResetRequested $event): void
    {
        try {
            Mail::to($event->email)->send(new PasswordResetMail(
                $event->resetUrl,
                $event->userName,
                $event->expiresInMinutes,
            ));

            Log::info('Password reset email sent', ['email' => $event->email]);
        } catch (\Exception $e) {
            Log::error('Failed to send password reset email', [
                'email' => $event->email,
                'error' => $e->getMessage(),
            ]);

            // Don't re-throw — we already inserted the token; the user can retry
        }
    }
}
