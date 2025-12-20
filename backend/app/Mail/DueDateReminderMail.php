<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Due Date Reminder Email
 * 
 * Sent to clients as a reminder that their invoice payment is due soon
 * or has become overdue.
 * 
 * @package App\Mail
 */
class DueDateReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Invoice data
     */
    public array $invoice;

    /**
     * Organization details
     */
    public array $org;

    /**
     * Reminder type: 'upcoming' or 'overdue'
     */
    public string $reminderType;

    /**
     * Days until due (positive) or days overdue (negative)
     */
    public int $daysRemaining;

    /**
     * Create a new message instance.
     *
     * @param array $invoice Invoice details
     * @param array $org Organization details
     * @param string $reminderType 'upcoming' or 'overdue'
     * @param int $daysRemaining Days until/past due date
     */
    public function __construct(array $invoice, array $org, string $reminderType, int $daysRemaining)
    {
        $this->invoice = $invoice;
        $this->org = $org;
        $this->reminderType = $reminderType;
        $this->daysRemaining = $daysRemaining;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $invoiceNumber = $this->invoice['invoice_number'] ?? 'N/A';
        
        if ($this->reminderType === 'overdue') {
            $subject = "⚠️ Overdue Invoice #{$invoiceNumber} - Payment Required";
        } else {
            $daysText = $this->daysRemaining === 1 ? 'Tomorrow' : "In {$this->daysRemaining} Days";
            $subject = "📅 Invoice #{$invoiceNumber} Due {$daysText}";
        }
        
        return new Envelope(subject: $subject);
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.due-date-reminder',
            with: [
                'invoiceNumber' => $this->invoice['invoice_number'] ?? 'N/A',
                'clientName' => $this->invoice['client_name'] ?? 'Valued Customer',
                'grandTotal' => number_format($this->invoice['grand_total'] ?? 0, 2),
                'currency' => $this->org['currency'] ?? 'PHP',
                'dueDate' => $this->invoice['due_date'] ?? null,
                'isOverdue' => $this->reminderType === 'overdue',
                'daysRemaining' => abs($this->daysRemaining),
                'orgName' => $this->org['name'] ?? 'GoSevia',
                'orgEmail' => $this->org['email'] ?? null,
                'orgPhone' => $this->org['phone'] ?? null,
                'paymentUrl' => $this->getPaymentUrl(),
            ],
        );
    }

    /**
     * Get the payment/invoice URL
     */
    protected function getPaymentUrl(): string
    {
        $invoiceId = $this->invoice['id'] ?? 0;
        return config('app.frontend_url', 'http://localhost:5173') . '/invoices/pay/' . $invoiceId;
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
