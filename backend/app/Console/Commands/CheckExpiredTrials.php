<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/**
 * Check for Expired Trials
 * 
 * Runs daily to find organizations with expired trials
 * and updates their subscription status accordingly.
 * 
 * @package App\Console\Commands
 */
class CheckExpiredTrials extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscription:check-expired 
                            {--dry-run : Show what would be updated without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check for and mark expired trial subscriptions';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $now = Carbon::now();

        $this->info('Checking for expired trials...');

        // Find trial subscriptions that have expired
        $expiredTrials = DB::table('orgs')
            ->where('subscription_status', 'trial')
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<', $now)
            ->get();

        if ($expiredTrials->isEmpty()) {
            $this->info('No expired trials found.');
            return Command::SUCCESS;
        }

        $this->info("Found {$expiredTrials->count()} expired trial(s).");

        foreach ($expiredTrials as $org) {
            if ($dryRun) {
                $this->line("[DRY RUN] Would mark org '{$org->name}' (ID: {$org->id}) as expired. Trial ended: {$org->trial_ends_at}");
            } else {
                DB::table('orgs')
                    ->where('id', $org->id)
                    ->update([
                        'subscription_status' => 'expired',
                        'updated_at' => $now,
                    ]);

                // Notify org owner about trial expiry
                \App\Events\TrialExpired::dispatch(
                    $org->id,
                    $org->name,
                    $org->trial_ends_at
                );

                $this->line("Marked org '{$org->name}' (ID: {$org->id}) as expired.");
            }
        }

        // Also check for past_due subscriptions that should be expired (grace period ended)
        $pastDueExpired = DB::table('orgs')
            ->where('subscription_status', 'past_due')
            ->whereNotNull('paid_until')
            ->where('paid_until', '<', $now->subDays(7)) // 7-day grace period
            ->get();

        if ($pastDueExpired->isNotEmpty()) {
            $this->info("Found {$pastDueExpired->count()} past-due subscription(s) to expire.");
            
            foreach ($pastDueExpired as $org) {
                if ($dryRun) {
                    $this->line("[DRY RUN] Would mark org '{$org->name}' (ID: {$org->id}) as expired (grace period ended).");
                } else {
                    DB::table('orgs')
                        ->where('id', $org->id)
                        ->update([
                            'subscription_status' => 'expired',
                            'updated_at' => $now,
                        ]);
                    $this->line("Marked org '{$org->name}' (ID: {$org->id}) as expired (grace period ended).");
                }
            }
        }

        $this->newLine();
        if ($dryRun) {
            $this->info('Dry run completed. No changes were made.');
        } else {
            $this->info('Expired trial check completed.');
        }

        return Command::SUCCESS;
    }
}
