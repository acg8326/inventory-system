<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Trial Expiring Reminder Email
 * 
 * Sent to organization admin when their trial is about to expire (3 days before).
 */
class TrialExpiringMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public array $org;
    public int $daysRemaining;

    public function __construct(array $org, int $daysRemaining)
    {
        $this->org = $org;
        $this->daysRemaining = $daysRemaining;
    }

    public function envelope(): Envelope
    {
        $subject = $this->daysRemaining <= 1
            ? 'Your GoSevia trial ends tomorrow!'
            : "Your GoSevia trial ends in {$this->daysRemaining} days";

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.trial-expiring',
        );
    }
}
