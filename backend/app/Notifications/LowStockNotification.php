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
        $threshold = $this->getEffectiveThreshold($notifiable);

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
        $threshold = $this->getEffectiveThreshold($notifiable);
        $orgName = $notifiable->org->name ?? 'Your Organization';

        $subject = $this->currentQuantity <= 0
            ? "⚠️ Out of Stock: {$this->inventory->name}"
            : "⚠️ Low Stock: {$this->inventory->name} ({$this->currentQuantity} left)";

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.low-stock-alert', [
                'orgName' => $orgName,
                'itemCount' => 1,
                'criticalCount' => $this->currentQuantity <= 0 ? 1 : 0,
                'items' => [[
                    'name' => $this->inventory->name,
                    'sku' => $this->inventory->sku,
                    'qty_on_hand' => $this->currentQuantity,
                    'reorder_point' => $threshold,
                ]],
            ]);
    }

    /**
     * Get the effective reorder threshold — item's own or global fallback.
     */
    private function getEffectiveThreshold($notifiable): int
    {
        $globalThreshold = \App\Models\OrgSetting::where('org_id', $notifiable->org_id)
            ->value('default_low_stock_threshold') ?? 0;

        return $this->inventory->getEffectiveReorderLevel($globalThreshold);
    }
}
