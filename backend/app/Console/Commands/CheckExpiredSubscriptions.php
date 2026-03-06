<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\Org;
use App\Models\Payment;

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

        $stalePayments = Payment::where('status', 'pending')
            ->where('created_at', '<', $now->copy()->subHours(24))
            ->get();

        foreach ($stalePayments as $payment) {
            $payment->markAsExpired();
            $expiredCheckouts++;
        }

        $this->info("Results:");
        $this->line("  Trials expired: {$expiredTrials}");
        $this->line("  Subscriptions flagged past due: {$pastDueSubscriptions}");
        $this->line("  Stale checkouts expired: {$expiredCheckouts}");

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
