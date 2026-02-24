<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when an admin creates (invites) a new user to the organization.
 *
 * The listener sends a welcome/invite email with temporary credentials.
 */
class UserInvited
{
    use Dispatchable, SerializesModels;

    public User $user;
    public string $temporaryPassword;
    public string $orgName;

    public function __construct(User $user, string $temporaryPassword, string $orgName)
    {
        $this->user = $user;
        $this->temporaryPassword = $temporaryPassword;
        $this->orgName = $orgName;
    }
}
