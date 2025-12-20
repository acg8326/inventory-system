<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Low Stock Alert Email
 * 
 * Sent to organization admins when inventory items fall below
 * their minimum stock threshold (reorder_point).
 * 
 * @package App\Mail
 */
class LowStockAlertMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Organization details
     */
    public array $org;

    /**
     * Low stock items data
     */
    public array $lowStockItems;

    /**
     * Create a new message instance.
     *
     * @param array $org Organization data
     * @param array $lowStockItems Array of inventory items below stock threshold
     */
    public function __construct(array $org, array $lowStockItems)
    {
        $this->org = $org;
        $this->lowStockItems = $lowStockItems;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '⚠️ Low Stock Alert - ' . count($this->lowStockItems) . ' Item(s) Need Attention',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.low-stock-alert',
            with: [
                'orgName' => $this->org['name'] ?? 'Your Organization',
                'items' => $this->lowStockItems,
                'itemCount' => count($this->lowStockItems),
                'criticalCount' => $this->getCriticalCount(),
            ],
        );
    }

    /**
     * Get the number of items with zero stock
     */
    protected function getCriticalCount(): int
    {
        return collect($this->lowStockItems)->filter(function ($item) {
            return ($item['qty_on_hand'] ?? 0) === 0;
        })->count();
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
