<?php

namespace App\Console\Commands;

use App\Mail\TrialFunnelMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class TestTrialFunnelEmails extends Command
{
    protected $signature = 'trial:test-emails {email : Email address to send test emails to} {--key= : Send only a specific email key (welcome, day2, day4, etc.)}';

    protected $description = 'Send all trial funnel emails to a test address for preview/testing';

    public function handle(): int
    {
        $email = $this->argument('email');
        $onlyKey = $this->option('key');

        $user = DB::table('users')->where('email', $email)->first();
        $org = $user ? DB::table('orgs')->where('id', $user->org_id)->first() : null;

        $orgData = [
            'id' => $org->id ?? 0,
            'name' => $org->name ?? 'My Test Company',
            'admin_name' => $user->name ?? 'there',
            'admin_email' => $email,
            'plan' => $org->plan ?? 'growth',
            'subscription_status' => $org->subscription_status ?? 'trial',
            'trial_ends_at' => $org->trial_ends_at ?? now()->addDays(14)->toDateString(),
        ];

        if ($user) {
            $this->info("Found user: {$user->name} (Org: {$orgData['name']})");
        } else {
            $this->warn("No user found with email {$email}, using placeholder data.");
        }

        $keys = $onlyKey
            ? [$onlyKey]
            : array_keys(TrialFunnelMail::EMAILS);

        $this->info("Sending " . count($keys) . " test email(s) to: {$email}");
        $this->newLine();

        foreach ($keys as $key) {
            $def = TrialFunnelMail::EMAILS[$key] ?? null;
            if (!$def) {
                $this->error("Unknown email key: {$key}");
                continue;
            }

            $this->line("  Sending [{$key}] — \"{$def['subject']}\"...");

            try {
                Mail::to($email)->send(new TrialFunnelMail($orgData, $key));
                $this->info("  Sent!");
            } catch (\Exception $e) {
                $this->error("  Failed: " . $e->getMessage());
            }

            if (count($keys) > 1) {
                sleep(1);
            }
        }

        $this->newLine();
        $this->info("Done. Check your inbox at: {$email}");

        return self::SUCCESS;
    }
}
