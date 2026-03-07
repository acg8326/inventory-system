<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Overdue Invoice Notification — database + mail channels.
 *
 * Stored in the `notifications` table for in-app display and
 * optionally sent as an email to org admins.
 */
class OverdueInvoiceNotification extends Notification
{
    use Queueable;

    protected object $invoice;
    protected int $daysOverdue;

    public function __construct(object $invoice, int $daysOverdue)
    {
        $this->invoice = $invoice;
        $this->daysOverdue = $daysOverdue;
    }

    /**
     * Channels: always store in DB, email only if org has alerts enabled.
     */
    public function via($notifiable): array
    {
        $channels = ['database'];

        // Check if the org has email alerts enabled (Growth tier)
        $orgSettings = \App\Models\OrgSetting::where('org_id', $notifiable->org_id)->first();
        if ($orgSettings && $orgSettings->invoice_status_alerts_enabled) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    /**
     * Data persisted in the `notifications.data` JSON column.
     */
    public function toArray($notifiable): array
    {
        $clientName = $this->invoice->client_name ?? 'Unknown Client';
        $invoiceNumber = $this->invoice->invoice_number ?? 'N/A';
        $grandTotal = $this->invoice->grand_total ?? 0;
        $dueDate = $this->invoice->due_date ?? null;

        return [
            'type' => 'invoice_overdue',
            'invoice_id' => $this->invoice->id,
            'invoice_number' => $invoiceNumber,
            'client_name' => $clientName,
            'grand_total' => $grandTotal,
            'due_date' => $dueDate,
            'days_overdue' => $this->daysOverdue,
            'urgency' => $this->daysOverdue >= 30 ? 'critical' : ($this->daysOverdue >= 7 ? 'high' : 'warning'),
            'message' => "Invoice #{$invoiceNumber} for {$clientName} is {$this->daysOverdue} day(s) overdue (₱" . number_format($grandTotal, 2) . ").",
        ];
    }

    /**
     * Email representation (only sent when 'mail' channel is active).
     */
    public function toMail($notifiable): MailMessage
    {
        $invoiceNumber = $this->invoice->invoice_number ?? 'N/A';
        $clientName = $this->invoice->client_name ?? 'Unknown Client';
        $grandTotal = number_format($this->invoice->grand_total ?? 0, 2);
        $dueDate = $this->invoice->due_date ?? 'N/A';
        $org = $notifiable->org;

        $subject = $this->daysOverdue >= 30
            ? "🚨 Critically Overdue: Invoice #{$invoiceNumber} ({$this->daysOverdue} days)"
            : "⚠️ Overdue Invoice: #{$invoiceNumber} - {$this->daysOverdue} day(s) past due";

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.due-date-reminder', [
                'isOverdue' => true,
                'daysRemaining' => $this->daysOverdue,
                'clientName' => $clientName,
                'invoiceNumber' => $invoiceNumber,
                'currency' => '₱',
                'grandTotal' => $grandTotal,
                'dueDate' => $dueDate,
                'orgName' => $org->name ?? 'GoSevia',
                'paymentUrl' => config('app.frontend_url', 'http://localhost:5173') . '/invoices',
                'orgEmail' => $org->email ?? null,
                'orgPhone' => $org->phone ?? null,
            ]);
    }
}
