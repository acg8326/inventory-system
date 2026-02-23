<?php

namespace App\Notifications;

use App\Models\Inventory;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Low Stock Notification — database + mail channels.
 *
 * Stored in the `notifications` table for in-app display and
 * optionally sent as an email to org admins.
 */
class LowStockNotification extends Notification
{
    use Queueable;

    protected Inventory $inventory;
    protected int $currentQuantity;

    public function __construct(Inventory $inventory, int $currentQuantity)
    {
        $this->inventory = $inventory;
        $this->currentQuantity = $currentQuantity;
    }

    /**
     * Channels: always store in DB, email only if org has alerts enabled.
     */
    public function via($notifiable): array
    {
        $channels = ['database'];

        // Check if the org has email alerts enabled (Growth tier)
        $orgSettings = \App\Models\OrgSetting::where('org_id', $notifiable->org_id)->first();
        if ($orgSettings && $orgSettings->low_stock_alerts_enabled) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    /**
     * Data persisted in the `notifications.data` JSON column.
     */
    public function toArray($notifiable): array
    {
        $threshold = $this->inventory->low_stock_threshold
            ?? $this->inventory->reorder_level;

        return [
            'type' => 'low_stock',
            'inventory_id' => $this->inventory->id,
            'item_name' => $this->inventory->name,
            'sku' => $this->inventory->sku,
            'qty_on_hand' => $this->currentQuantity,
            'threshold' => $threshold,
            'urgency' => $this->currentQuantity <= 0 ? 'critical' : 'warning',
            'message' => $this->currentQuantity <= 0
                ? "{$this->inventory->name} is out of stock!"
                : "{$this->inventory->name} is low on stock ({$this->currentQuantity} remaining, threshold: {$threshold}).",
        ];
    }

    /**
     * Email representation (only sent when 'mail' channel is active).
     */
    public function toMail($notifiable): MailMessage
    {
        $threshold = $this->inventory->low_stock_threshold
            ?? $this->inventory->reorder_level;

        $subject = $this->currentQuantity <= 0
            ? "⚠️ Out of Stock: {$this->inventory->name}"
            : "⚠️ Low Stock: {$this->inventory->name} ({$this->currentQuantity} left)";

        return (new MailMessage)
            ->subject($subject)
            ->greeting("Low Stock Alert")
            ->line("**{$this->inventory->name}** (SKU: {$this->inventory->sku})")
            ->line("Current quantity: **{$this->currentQuantity}**")
            ->line("Reorder threshold: **{$threshold}**")
            ->action('View Inventory', url('/inventory'))
            ->line('Please restock this item as soon as possible.');
    }
}
