<?php

namespace App\Listeners;

use App\Events\InvoiceOverdueDetected;
use App\Models\User;
use App\Notifications\OverdueInvoiceNotification;
use Illuminate\Support\Facades\Log;

/**
 * Listens for InvoiceOverdueDetected and sends notifications to org admins/owners.
 *
 * Includes a 24-hour cooldown per invoice to prevent notification spam
 * (overdue invoices don't change status rapidly like stock).
 */
class SendOverdueInvoiceNotification
{
    public function handle(InvoiceOverdueDetected $event): void
    {
        $invoice = $event->invoice;
        $orgId = $event->orgId;
        $daysOverdue = $event->daysOverdue;

        // Dedup: skip if an overdue notification for this invoice was sent in the last 24 hours
        $recentExists = \DB::table('notifications')
            ->where('type', OverdueInvoiceNotification::class)
            ->where('created_at', '>=', now()->subDay())
            ->whereRaw("JSON_EXTRACT(data, '$.invoice_id') = ?", [$invoice->id])
            ->exists();

        if ($recentExists) {
            Log::debug("Overdue invoice notification skipped (cooldown): Invoice #{$invoice->invoice_number} [ID:{$invoice->id}]");
            return;
        }

        // Get owner + admin users for this org
        $admins = User::where('org_id', $orgId)
            ->whereIn('role', ['owner', 'admin'])
            ->whereNotNull('email')
            ->get();

        if ($admins->isEmpty()) {
            Log::warning("No admin users found for org {$orgId} — overdue invoice notification not sent.");
            return;
        }

        // Send notification to each admin (database + conditional email)
        foreach ($admins as $admin) {
            try {
                $admin->notify(new OverdueInvoiceNotification($invoice, $daysOverdue));
            } catch (\Exception $e) {
                Log::error("Failed to notify user {$admin->id} about overdue invoice: {$e->getMessage()}");
            }
        }

        Log::info("Overdue invoice notification sent for Invoice #{$invoice->invoice_number} ({$daysOverdue} days overdue) to {$admins->count()} admin(s).");
    }
}
