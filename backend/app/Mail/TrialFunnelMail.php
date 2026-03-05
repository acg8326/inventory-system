<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TrialFunnelMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public array $org;
    public string $emailKey;
    public string $userName;
    public string $frontendUrl;

    public const EMAILS = [
        'welcome'  => ['subject' => 'Welcome to GoSevia — let\'s get you set up', 'view' => 'emails.trial-funnel.welcome',  'day' => 0],
        'day2'     => ['subject' => 'Start with this: add your inventory',        'view' => 'emails.trial-funnel.day2',     'day' => 2],
        'day4'     => ['subject' => 'Create your first invoice',                   'view' => 'emails.trial-funnel.day4',     'day' => 4],
        'day6'     => ['subject' => 'See how your business is performing',         'view' => 'emails.trial-funnel.day6',     'day' => 6],
        'day9'     => ['subject' => 'Avoid these common inventory mistakes',       'view' => 'emails.trial-funnel.day9',     'day' => 9],
        'day12'    => ['subject' => 'Your trial ends soon',                        'view' => 'emails.trial-funnel.day12',    'day' => 12],
        'day14'    => ['subject' => 'Last day of your GoSevia trial',              'view' => 'emails.trial-funnel.day14',    'day' => 14],
        'day16'    => ['subject' => 'Did something stop you?',                     'view' => 'emails.trial-funnel.day16',    'day' => 16],
    ];

    public function __construct(array $org, string $emailKey)
    {
        $this->org = $org;
        $this->emailKey = $emailKey;
        $this->userName = $org['admin_name'] ?? 'there';
        $this->frontendUrl = config('app.frontend_url', 'http://localhost:5173');
    }

    public function envelope(): Envelope
    {
        $definition = self::EMAILS[$this->emailKey] ?? null;
        $subject = $definition['subject'] ?? 'GoSevia — Your Trial Update';

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        $definition = self::EMAILS[$this->emailKey] ?? null;
        $view = $definition['view'] ?? 'emails.trial-funnel.welcome';

        return new Content(view: $view);
    }
}
