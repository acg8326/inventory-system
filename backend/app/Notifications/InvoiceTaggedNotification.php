<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvoiceTaggedNotification extends Notification
{
    use Queueable;

    protected $invoice;
    protected $tagger;
    protected ?string $note;

    public function __construct($invoice, $tagger, ?string $note = null)
    {
        $this->invoice = $invoice;
        $this->tagger = $tagger;
        $this->note = $note;
    }

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'invoice_tagged',
            'invoice_id' => $this->invoice->id,
            'invoice_number' => $this->invoice->invoice_number,
            'tagger_id' => $this->tagger->id,
            'tagger_name' => $this->tagger->name,
            'note' => $this->note ? \Illuminate\Support\Str::limit($this->note, 120) : null,
            'message' => "{$this->tagger->name} assigned you to Invoice #{$this->invoice->invoice_number}.",
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $orgName = $notifiable->org->name ?? 'GoSevia';
        $frontendUrl = config('app.frontend_url', 'http://localhost:5173');

        return (new MailMessage)
            ->subject("📌 {$this->tagger->name} assigned you to Invoice #{$this->invoice->invoice_number}")
            ->view('emails.invoice-tagged', [
                'recipientName' => $notifiable->name,
                'taggerName' => $this->tagger->name,
                'invoiceNumber' => $this->invoice->invoice_number,
                'note' => $this->note,
                'orgName' => $orgName,
                'invoiceUrl' => $frontendUrl . '/invoices/' . $this->invoice->id,
            ]);
    }
}
