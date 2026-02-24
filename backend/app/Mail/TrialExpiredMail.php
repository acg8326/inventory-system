<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email sent to org owner when their trial period expires.
 */
class TrialExpiredMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $userName;
    public string $orgName;
    public string $trialEndedAt;
    public string $upgradeUrl;

    public function __construct(string $userName, string $orgName, string $trialEndedAt)
    {
        $this->userName = $userName;
        $this->orgName = $orgName;
        $this->trialEndedAt = $trialEndedAt;
        $this->upgradeUrl = config('app.frontend_url', 'http://localhost:5173') . '/settings';
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Your GoSevia trial has expired — {$this->orgName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.trial-expired',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
