<?php

namespace App\Console\Commands;

use App\Mail\LowStockAlertMail;
use App\Models\User;
use App\Services\PlanService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Send Low Stock Alert Emails
 *
 * Checks all organizations with email alerts enabled and sends
 * notifications for items below their reorder point.
 */
class SendLowStockAlerts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'alerts:low-stock 
                            {--org= : Specific organization ID to check}
                            {--dry-run : Show what would be sent without actually sending}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send low stock alert emails to organizations with the feature enabled';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $planService = app(PlanService::class);
        $dryRun = $this->option('dry-run');
        $specificOrg = $this->option('org');

        $this->info('Checking for low stock items...');

        // Get organizations with email alerts enabled (Growth tier only)
        $query = DB::table('orgs')
            ->join('org_settings', 'orgs.id', '=', 'org_settings.org_id')
            ->select('orgs.id', 'orgs.name', 'orgs.plan', 'org_settings.low_stock_alerts_enabled')
            ->where('org_settings.low_stock_alerts_enabled', true)
            ->where('orgs.plan', 'growth'); // Only Growth tier has email alerts

        if ($specificOrg) {
            $query->where('orgs.id', $specificOrg);
        }

        $orgs = $query->get();

        if ($orgs->isEmpty()) {
            $this->info('No organizations with low stock alerts enabled.');

            return Command::SUCCESS;
        }

        $totalAlertsSent = 0;

        foreach ($orgs as $org) {
            // Verify the organization has the feature
            if (! $planService->orgCanAccessFeature($org, 'email_alerts')) {
                $this->warn("Org {$org->name} (ID: {$org->id}) - Email alerts not available on current plan.");

                continue;
            }

            // Get low stock items for this organization
            // Items with their own reorder_level use that; items without use the global threshold
            $globalThreshold = DB::table('org_settings')
                ->where('org_id', $org->id)
                ->value('default_low_stock_threshold') ?? 0;

            $lowStockItems = DB::table('inventory')
                ->select('id', 'name', 'sku', 'qty_on_hand', 'reorder_level', 'category')
                ->where('org_id', $org->id)
                ->where(function ($query) use ($globalThreshold) {
                    // Items with their own reorder level
                    $query->where(function ($q) {
                        $q->where('reorder_level', '>', 0)
                            ->whereColumn('qty_on_hand', '<=', 'reorder_level');
                    });
                    // Items without reorder level but below global threshold
                    if ($globalThreshold > 0) {
                        $query->orWhere(function ($q) use ($globalThreshold) {
                            $q->where(function ($inner) {
                                $inner->where('reorder_level', 0)
                                    ->orWhereNull('reorder_level');
                            })->where('qty_on_hand', '<=', $globalThreshold);
                        });
                    }
                })
                ->orderBy('qty_on_hand', 'asc')
                ->get()
                ->map(fn ($item) => (array) $item)
                ->toArray();

            if (empty($lowStockItems)) {
                $this->line("Org {$org->name} (ID: {$org->id}) - No low stock items.");

                continue;
            }

            $this->info("Org {$org->name} (ID: {$org->id}) - Found ".count($lowStockItems).' low stock item(s).');

            // Get admin users for this organization
            $admins = User::where('org_id', $org->id)
                ->whereIn('role', ['owner', 'admin'])
                ->whereNotNull('email')
                ->get();

            if ($admins->isEmpty()) {
                $this->warn('  No admin users found with email addresses.');

                continue;
            }

            $orgData = [
                'id' => $org->id,
                'name' => $org->name,
            ];

            foreach ($admins as $admin) {
                if ($dryRun) {
                    $this->line("  [DRY RUN] Would send alert to: {$admin->email}");
                } else {
                    try {
                        Mail::to($admin->email)->queue(new LowStockAlertMail($orgData, $lowStockItems));
                        $this->line("  Queued alert for: {$admin->email}");
                        $totalAlertsSent++;
                    } catch (\Exception $e) {
                        $this->error("  Failed to send to {$admin->email}: ".$e->getMessage());
                    }
                }
            }
        }

        $this->newLine();
        if ($dryRun) {
            $this->info('Dry run completed. No emails were actually sent.');
        } else {
            $this->info("Low stock alert check completed. {$totalAlertsSent} email(s) queued.");
        }

        return Command::SUCCESS;
    }
}
