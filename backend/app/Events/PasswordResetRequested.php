<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a user requests a password reset.
 *
 * The listener sends the PasswordResetMail asynchronously
 * so the HTTP response isn't blocked by SMTP latency.
 */
class PasswordResetRequested
{
    use Dispatchable, SerializesModels;

    public string $email;
    public string $resetUrl;
    public string $userName;
    public int $expiresInMinutes;

    public function __construct(string $email, string $resetUrl, string $userName, int $expiresInMinutes = 60)
    {
        $this->email = $email;
        $this->resetUrl = $resetUrl;
        $this->userName = $userName;
        $this->expiresInMinutes = $expiresInMinutes;
    }
}
