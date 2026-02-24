<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when an organization's trial period expires.
 *
 * The listener notifies the org owner via email and in-app notification
 * so they aren't silently locked out.
 */
class TrialExpired
{
    use Dispatchable, SerializesModels;

    public int $orgId;
    public string $orgName;
    public string $trialEndedAt;

    public function __construct(int $orgId, string $orgName, string $trialEndedAt)
    {
        $this->orgId = $orgId;
        $this->orgName = $orgName;
        $this->trialEndedAt = $trialEndedAt;
    }
}
