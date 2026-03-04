<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a user requests a password reset.
 * Dispatched from AuthController::forgotPassword().
 */
class PasswordResetRequested
{
    use Dispatchable, SerializesModels;

    public string $email;
    public string $resetUrl;
    public string $userName;
    public int $expiresIn;

    public function __construct(string $email, string $resetUrl, string $userName, int $expiresIn = 60)
    {
        $this->email = $email;
        $this->resetUrl = $resetUrl;
        $this->userName = $userName;
        $this->expiresIn = $expiresIn;
    }
}
