<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use App\Models\Org;
use App\Models\Payment;
use App\Mail\TrialExpiringMail;

/**
 * CheckExpiredSubscriptions
 * 
 * Automatically manages subscription lifecycle:
 * - Expires trials past their end date
 * - Flags active subscriptions past their paid_until as past_due
 * - Expires pending checkout sessions older than 24 hours
 * 
 * Should be scheduled to run daily via Laravel's task scheduler.
 * 
 * Usage: php artisan subscription:check-expired
 */
class CheckExpiredSubscriptions extends Command
{
    protected $signature = 'subscription:check-expired';
    protected $description = 'Check and update expired trials and subscriptions';

    public function handle(): int
    {
        $this->info('Checking for expired subscriptions...');
        $now = Carbon::now();
        $expiredTrials = 0;
        $pastDueSubscriptions = 0;
        $expiredCheckouts = 0;

        // 1. Expire trials past their end date
        $trialOrgs = Org::where('subscription_status', 'trial')
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<', $now)
            ->get();

        foreach ($trialOrgs as $org) {
            $org->subscription_status = 'expired';
            $org->save();
            $expiredTrials++;

            Log::info('Trial expired', [
                'org_id' => $org->id,
                'org_name' => $org->name,
                'trial_ended' => $org->trial_ends_at->toDateString(),
            ]);
        }

        // 2. Flag active subscriptions past their paid_until as past_due
        $pastDueOrgs = Org::where('subscription_status', 'active')
            ->whereNotNull('paid_until')
            ->where('paid_until', '<', $now)
            ->get();

        foreach ($pastDueOrgs as $org) {
            $org->subscription_status = 'past_due';
            $org->save();
            $pastDueSubscriptions++;

            Log::info('Subscription past due', [
                'org_id' => $org->id,
                'org_name' => $org->name,
                'paid_until' => $org->paid_until->toDateString(),
            ]);
        }

        // 3. Expire stale pending checkout sessions (older than 24 hours)
        $stalePayments = Payment::where('status', 'pending')
            ->where('created_at', '<', $now->copy()->subHours(24))
            ->get();

        foreach ($stalePayments as $payment) {
            $payment->markAsExpired();
            $expiredCheckouts++;
        }

        // Summary
        $this->info("Results:");
        $this->line("  Trials expired: {$expiredTrials}");
        $this->line("  Subscriptions flagged past due: {$pastDueSubscriptions}");
        $this->line("  Stale checkouts expired: {$expiredCheckouts}");

        // 4. Send trial expiring reminders (3 days before and 1 day before)
        $remindersSent = 0;
        $reminderOrgs = Org::where('subscription_status', 'trial')
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '>', $now)
            ->get();

        foreach ($reminderOrgs as $org) {
            $daysLeft = $now->diffInDays($org->trial_ends_at, false);
            // Send reminder at 3 days and 1 day before expiry
            if (in_array($daysLeft, [3, 1])) {
                try {
                    $admin = $org->users()->where('role', 'admin')->first();
                    if ($admin) {
                        Mail::to($admin->email)->send(new TrialExpiringMail(
                            [
                                'name' => $org->name,
                                'admin_name' => $admin->name,
                            ],
                            $daysLeft
                        ));
                        $remindersSent++;
                    }
                } catch (\Exception $e) {
                    Log::warning('Failed to send trial expiring email', [
                        'org_id' => $org->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        $this->line("  Trial expiry reminders sent: {$remindersSent}");

        if ($expiredTrials > 0 || $pastDueSubscriptions > 0) {
            Log::info('Subscription check completed', [
                'expired_trials' => $expiredTrials,
                'past_due_subscriptions' => $pastDueSubscriptions,
                'expired_checkouts' => $expiredCheckouts,
            ]);
        }

        return Command::SUCCESS;
    }
}
