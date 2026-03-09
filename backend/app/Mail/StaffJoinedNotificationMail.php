<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StaffJoinedNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public string $adminName;
    public string $staffName;
    public string $settingsLink;

    /**
     * Create a new message instance.
     */
    public function __construct(string $adminName, string $staffName, string $settingsLink)
    {
        $this->adminName = $adminName;
        $this->staffName = $staffName;
        $this->settingsLink = $settingsLink;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Staff member joined your GoSevia workspace',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.staff-joined-notification',
        );
    }

    /**
     * Get the attachments for the message.
     */
    public function attachments(): array
    {
        return [];
    }
}
