<?php

namespace App\Listeners;

use App\Events\PasswordResetRequested;
use App\Mail\PasswordResetMail;
use Illuminate\Support\Facades\Mail;

/**
 * Listens for PasswordResetRequested and sends the reset email.
 */
class SendPasswordResetEmail
{
    public function handle(PasswordResetRequested $event): void
    {
        Mail::to($event->email)->send(
            new PasswordResetMail($event->resetUrl, $event->userName, $event->expiresIn)
        );
    }
}
