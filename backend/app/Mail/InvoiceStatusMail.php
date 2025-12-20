<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\Invoice;

/**
 * Invoice Status Update Email
 * 
 * Sent to clients when their invoice status changes
 * (e.g., draft → final, payment received).
 * 
 * @package App\Mail
 */
class InvoiceStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * The invoice instance
     */
    public Invoice $invoice;

    /**
     * The previous status
     */
    public string $previousStatus;

    /**
     * The new status
     */
    public string $newStatus;

    /**
     * Organization details
     */
    public array $org;

    /**
     * Create a new message instance.
     *
     * @param Invoice $invoice The updated invoice
     * @param string $previousStatus The status before the update
     * @param string $newStatus The new status
     * @param array $org Organization details
     */
    public function __construct(Invoice $invoice, string $previousStatus, string $newStatus, array $org)
    {
        $this->invoice = $invoice;
        $this->previousStatus = $previousStatus;
        $this->newStatus = $newStatus;
        $this->org = $org;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $statusLabel = $this->getStatusLabel($this->newStatus);
        
        return new Envelope(
            subject: "Invoice #{$this->invoice->invoice_number} - {$statusLabel}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.invoice-status',
            with: [
                'invoiceNumber' => $this->invoice->invoice_number,
                'clientName' => $this->invoice->client->name ?? 'Valued Customer',
                'grandTotal' => number_format($this->invoice->grand_total, 2),
                'currency' => $this->org['currency'] ?? 'PHP',
                'previousStatus' => $this->getStatusLabel($this->previousStatus),
                'newStatus' => $this->getStatusLabel($this->newStatus),
                'dueDate' => $this->invoice->due_date,
                'orgName' => $this->org['name'] ?? 'GoSevia',
                'invoiceUrl' => $this->getInvoiceUrl(),
            ],
        );
    }

    /**
     * Get human-readable status label
     */
    protected function getStatusLabel(string $status): string
    {
        $labels = [
            'draft' => 'Draft',
            'final' => 'Finalized',
            'sent' => 'Sent',
            'viewed' => 'Viewed',
            'paid' => 'Paid',
            'overdue' => 'Overdue',
            'cancelled' => 'Cancelled',
        ];

        return $labels[$status] ?? ucfirst($status);
    }

    /**
     * Get the invoice view URL
     */
    protected function getInvoiceUrl(): string
    {
        // This would be the public invoice URL for clients
        return config('app.frontend_url', 'http://localhost:5173') . '/invoices/view/' . $this->invoice->id;
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
