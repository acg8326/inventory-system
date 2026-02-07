<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;

/**
 * Sync Plan Features Command
 * 
 * Syncs org_settings feature flags with plan configuration for all existing organizations.
 * Run this after deploying updates to plan features or after adding new feature columns.
 * 
 * Usage: php artisan plan:sync-features
 */
class SyncPlanFeatures extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'plan:sync-features 
                            {--org= : Specific org ID to sync (optional)}
                            {--dry-run : Show what would be updated without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync org_settings feature flags with plan configuration for all organizations';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');
        $specificOrg = $this->option('org');

        $this->info('=== Syncing Plan Features to Organizations ===');
        
        if ($dryRun) {
            $this->warn('DRY RUN MODE - No changes will be made');
        }

        // Get all organizations or specific one
        $query = DB::table('orgs')->select('id', 'name', 'plan');
        
        if ($specificOrg) {
            $query->where('id', $specificOrg);
        }
        
        $orgs = $query->get();

        if ($orgs->isEmpty()) {
            $this->error('No organizations found.');
            return 1;
        }

        $this->info("Found {$orgs->count()} organization(s) to process.");
        $this->newLine();

        $updated = 0;
        $skipped = 0;
        $errors = 0;

        foreach ($orgs as $org) {
            $planSlug = $org->plan ?? 'basic';
            $plan = Config::get("plans.plans.{$planSlug}");

            if (!$plan) {
                $this->error("  [ERROR] Unknown plan '{$planSlug}' for org {$org->id} ({$org->name})");
                $errors++;
                continue;
            }

            // Build feature settings from plan config
            $features = $this->getPlanFeatureSettings($plan);

            $this->line("Processing: {$org->name} (ID: {$org->id}, Plan: {$planSlug})");
            
            if ($dryRun) {
                $this->table(
                    ['Feature', 'Value'],
                    collect($features)->map(fn($v, $k) => [$k, $v ? 'true' : 'false'])->toArray()
                );
            } else {
                try {
                    // Check if org_settings exists
                    $exists = DB::table('org_settings')->where('org_id', $org->id)->exists();
                    
                    if ($exists) {
                        DB::table('org_settings')
                            ->where('org_id', $org->id)
                            ->update(array_merge($features, ['updated_at' => now()]));
                    } else {
                        // Create org_settings if it doesn't exist
                        DB::table('org_settings')->insert(array_merge(
                            ['org_id' => $org->id],
                            $this->getDefaultSettings(),
                            $features,
                            ['created_at' => now(), 'updated_at' => now()]
                        ));
                    }
                    
                    $this->info("  ✓ Updated");
                    $updated++;
                } catch (\Exception $e) {
                    $this->error("  ✗ Error: " . $e->getMessage());
                    $errors++;
                }
            }
        }

        $this->newLine();
        $this->info('=== Sync Complete ===');
        $this->line("Updated: {$updated}");
        $this->line("Skipped: {$skipped}");
        
        if ($errors > 0) {
            $this->error("Errors: {$errors}");
        }

        if ($dryRun) {
            $this->newLine();
            $this->warn('This was a dry run. Run without --dry-run to apply changes.');
        }

        return $errors > 0 ? 1 : 0;
    }

    /**
     * Get feature settings based on plan configuration
     */
    private function getPlanFeatureSettings(array $plan): array
    {
        $advancedFeatures = $plan['advanced_features'] ?? [];
        $emailAlerts = $plan['email_alerts'] ?? [];
        $reports = $plan['reports'] ?? [];

        return [
            // Advanced features from plan
            'editable_invoice_templates' => $advancedFeatures['editable_invoice_templates'] ?? false,
            'bulk_import_enabled' => $advancedFeatures['bulk_import'] ?? false,
            'csv_export_enabled' => $reports['csv_export'] ?? false,
            'enhanced_reports_enabled' => $advancedFeatures['enhanced_reports'] ?? false,
            
            // Email alerts from plan
            'due_date_reminders_enabled' => $emailAlerts['due_date_reminders'] ?? false,
            
            // Invoice customization (Growth+ feature)
            'invoice_customization_enabled' => $advancedFeatures['editable_invoice_templates'] ?? false,
        ];
    }

    /**
     * Get default settings for new org_settings records
     */
    private function getDefaultSettings(): array
    {
        return [
            'business_type' => 'mixed',
            'invoices_enabled' => true,
            'customer_reports_enabled' => true,
            'default_pricing_mode' => 'flex',
            'inventory_mode' => 'invoice',
            'allow_stock_restoration' => true,
            'require_void_approval' => false,
            'void_time_limit_hours' => 24,
            'stock_deduction_timing' => 'final',
            'active_invoice_template' => 'default',
            'low_stock_alerts_enabled' => true,
            'invoice_status_alerts_enabled' => true,
        ];
    }
}
