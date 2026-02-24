<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Welcome/invite email sent to newly created organization members.
 */
class UserInviteMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;
    public string $temporaryPassword;
    public string $orgName;
    public string $loginUrl;

    public function __construct(User $user, string $temporaryPassword, string $orgName)
    {
        $this->user = $user;
        $this->temporaryPassword = $temporaryPassword;
        $this->orgName = $orgName;
        $this->loginUrl = config('app.frontend_url', 'http://localhost:5173') . '/login';
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "You've been invited to {$this->orgName} on GoSevia",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.user-invite',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
