<?php

namespace App\Listeners;

use App\Events\LowStockDetected;
use App\Models\User;
use App\Notifications\LowStockNotification;
use Illuminate\Support\Facades\Log;

/**
 * Listens for LowStockDetected and sends notifications to org admins/owners.
 *
 * Includes a 1-hour cooldown per inventory item to prevent notification spam
 * when the same item is repeatedly deducted within a short window.
 */
class SendLowStockNotification
{
    /**
     * In-memory cooldown tracker won't persist across requests,
     * so we use the notifications table itself as a dedup check.
     */
    public function handle(LowStockDetected $event): void
    {
        $inventory = $event->inventory;
        $currentQty = $event->currentQuantity;

        // Dedup: skip if a low-stock notification for this item was sent in the last hour
        $recentExists = \DB::table('notifications')
            ->where('type', \App\Notifications\LowStockNotification::class)
            ->where('created_at', '>=', now()->subHour())
            ->whereRaw("JSON_EXTRACT(data, '$.inventory_id') = ?", [$inventory->id])
            ->exists();

        if ($recentExists) {
            Log::debug("Low stock notification skipped (cooldown): {$inventory->name} [ID:{$inventory->id}]");
            return;
        }

        // Get owner + admin users for this org
        $admins = User::where('org_id', $inventory->org_id)
            ->whereIn('role', ['owner', 'admin'])
            ->whereNotNull('email')
            ->get();

        if ($admins->isEmpty()) {
            Log::warning("No admin users found for org {$inventory->org_id} — low stock notification not sent.");
            return;
        }

        // Send notification to each admin (database + conditional email)
        foreach ($admins as $admin) {
            try {
                $admin->notify(new LowStockNotification($inventory, $currentQty));
            } catch (\Exception $e) {
                Log::error("Failed to notify user {$admin->id} about low stock: {$e->getMessage()}");
            }
        }

        Log::info("Low stock notification sent for {$inventory->name} (qty: {$currentQty}) to {$admins->count()} admin(s).");
    }
}
