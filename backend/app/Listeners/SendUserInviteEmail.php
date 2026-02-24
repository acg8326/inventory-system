<?php

namespace App\Listeners;

use App\Events\UserInvited;
use App\Mail\UserInviteMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends a welcome/invite email to a newly created org member.
 */
class SendUserInviteEmail
{
    public function handle(UserInvited $event): void
    {
        try {
            Mail::to($event->user->email)->send(new UserInviteMail(
                $event->user,
                $event->temporaryPassword,
                $event->orgName,
            ));

            Log::info('User invite email sent', [
                'user_id' => $event->user->id,
                'email' => $event->user->email,
                'org' => $event->orgName,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send user invite email', [
                'user_id' => $event->user->id,
                'email' => $event->user->email,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
