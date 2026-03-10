<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Subscription Invoice Email
 *
 * Sent to organization admin after a successful payment.
 * Contains a detailed invoice with VAT breakdown, invoice number,
 * payment info, and service description.
 */
class SubscriptionInvoiceMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public array $org;
    public array $invoice;

    public function __construct(array $org, array $invoice)
    {
        $this->org = $org;
        $this->invoice = $invoice;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'GoSevia Subscription Invoice ' . ($this->invoice['invoice_number'] ?? ''),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.subscription-invoice',
        );
    }
}
