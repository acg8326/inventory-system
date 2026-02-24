<?php

namespace App\Listeners;

use App\Events\TrialExpired;
use App\Mail\TrialExpiredMail;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Notifies the org owner when their trial expires
 * so they aren't silently locked out.
 */
class SendTrialExpiredNotification
{
    public function handle(TrialExpired $event): void
    {
        $owner = User::where('org_id', $event->orgId)
            ->where('role', 'owner')
            ->first();

        if (!$owner) {
            Log::warning("No owner found for org {$event->orgId} — trial expiry notification skipped.");
            return;
        }

        try {
            Mail::to($owner->email)->send(new TrialExpiredMail(
                $owner->name,
                $event->orgName,
                $event->trialEndedAt,
            ));

            Log::info("Trial expired notification sent to {$owner->email} for org '{$event->orgName}'.");
        } catch (\Exception $e) {
            Log::error("Failed to send trial expired email to {$owner->email}: {$e->getMessage()}");
        }
    }
}
