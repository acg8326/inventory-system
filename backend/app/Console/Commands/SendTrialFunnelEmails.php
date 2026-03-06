<?php

namespace App\Console\Commands;

use App\Mail\TrialFunnelMail;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendTrialFunnelEmails extends Command
{
    protected $signature = 'trial:send-funnel-emails {--dry-run : Preview what would be sent without actually sending}';

    protected $description = 'Send scheduled trial onboarding funnel emails to trial users';

    // email_key => days since trial started (welcome is sent on registration, not here)
    private const FUNNEL_SCHEDULE = [
        'day2'  => 2,
        'day4'  => 4,
        'day6'  => 6,
        'day9'  => 9,
        'day12' => 12,
        'day14' => 14,
        'day16' => 16,
    ];

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $sent = 0;
        $skipped = 0;

        $this->info('Trial Funnel Email Check — ' . now()->format('Y-m-d H:i'));

        if ($dryRun) {
            $this->warn('DRY RUN — no emails will be sent.');
        }

        $trialOrgs = DB::table('orgs')
            ->whereNotNull('trial_ends_at')
            ->get();

        foreach ($trialOrgs as $org) {
            $trialStart = Carbon::parse($org->trial_ends_at)->subDays(14);
            $daysSinceSignup = (int) $trialStart->diffInDays(now(), false);

            $hasUpgraded = in_array($org->subscription_status, ['active']) && $org->paid_until !== null;

            foreach (self::FUNNEL_SCHEDULE as $emailKey => $sendDay) {
                if ($daysSinceSignup < $sendDay || $daysSinceSignup > $sendDay + 1) {
                    continue;
                }

                if ($emailKey === 'day16' && $hasUpgraded) {
                    continue;
                }

                if ($emailKey !== 'day16' && $hasUpgraded) {
                    continue;
                }

                $alreadySent = DB::table('trial_funnel_emails')
                    ->where('org_id', $org->id)
                    ->where('email_key', $emailKey)
                    ->exists();

                if ($alreadySent) {
                    continue;
                }

                $admin = DB::table('users')
                    ->where('org_id', $org->id)
                    ->where('role', 'admin')
                    ->first();

                if (!$admin) {
                    $this->warn("  Org #{$org->id} ({$org->name}): No admin found, skipping.");
                    $skipped++;
                    continue;
                }

                $orgData = [
                    'id' => $org->id,
                    'name' => $org->name,
                    'admin_name' => $admin->name,
                    'admin_email' => $admin->email,
                    'plan' => $org->plan,
                    'subscription_status' => $org->subscription_status,
                    'trial_ends_at' => $org->trial_ends_at,
                ];

                if ($dryRun) {
                    $this->line("  [DRY] [{$emailKey}] to {$admin->email} (Org: {$org->name}, Day {$daysSinceSignup})");
                    $sent++;
                    continue;
                }

                try {
                    Mail::to($admin->email)->send(new TrialFunnelMail($orgData, $emailKey));

                    DB::table('trial_funnel_emails')->insert([
                        'org_id' => $org->id,
                        'email_key' => $emailKey,
                        'sent_at' => now(),
                    ]);

                    $this->line("  Sent [{$emailKey}] to {$admin->email} (Org: {$org->name})");
                    $sent++;
                } catch (\Exception $e) {
                    $this->error("  Failed [{$emailKey}] to {$admin->email}: " . $e->getMessage());
                    $skipped++;
                }
            }
        }

        $this->info("Done. Sent: {$sent}, Skipped: {$skipped}");

        return self::SUCCESS;
    }
}
