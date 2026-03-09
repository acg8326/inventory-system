<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Events\InvoiceOverdueDetected;
use Carbon\Carbon;

/**
 * Check for Overdue Invoices
 *
 * Scans all organizations for finalized invoices past their due date
 * and dispatches InvoiceOverdueDetected events so admins get notified.
 */
class CheckOverdueInvoices extends Command
{
    protected $signature = 'alerts:overdue-invoices
                            {--org= : Specific organization ID to check}
                            {--dry-run : Show what would be sent without actually sending}';

    protected $description = 'Check for overdue invoices and notify org admins';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $specificOrg = $this->option('org');
        $today = Carbon::today();

        $this->info('Checking for overdue invoices...');

        // Get overdue invoices (status = final, due_date < today)
        $query = DB::table('invoices')
            ->join('clients', 'invoices.client_id', '=', 'clients.id')
            ->select(
                'invoices.id',
                'invoices.org_id',
                'invoices.invoice_number',
                'invoices.grand_total',
                'invoices.due_date',
                'invoices.status',
                'clients.name as client_name',
                'clients.email as client_email'
            )
            ->where('invoices.status', 'unpaid')
            ->whereNotNull('invoices.due_date')
            ->whereDate('invoices.due_date', '<', $today);

        if ($specificOrg) {
            $query->where('invoices.org_id', $specificOrg);
        }

        $overdueInvoices = $query->get();

        if ($overdueInvoices->isEmpty()) {
            $this->info('No overdue invoices found.');
            return Command::SUCCESS;
        }

        $this->info("Found {$overdueInvoices->count()} overdue invoice(s).");

        $totalAlerts = 0;

        foreach ($overdueInvoices as $invoice) {
            $dueDate = Carbon::parse($invoice->due_date);
            $daysOverdue = (int) $dueDate->diffInDays($today, false);

            if ($dryRun) {
                $this->line("  [DRY RUN] Invoice #{$invoice->invoice_number} - {$invoice->client_name} - {$daysOverdue} day(s) overdue - ₱" . number_format($invoice->grand_total, 2));
            } else {
                // Update invoice status from 'unpaid' to 'overdue'
                DB::table('invoices')
                    ->where('id', $invoice->id)
                    ->update(['status' => 'overdue', 'updated_at' => now()]);

                InvoiceOverdueDetected::dispatch($invoice, $invoice->org_id, $daysOverdue);
                $this->line("  Status → overdue + alert dispatched: Invoice #{$invoice->invoice_number} - {$daysOverdue} day(s) overdue");
                $totalAlerts++;
            }
        }

        $this->newLine();
        if ($dryRun) {
            $this->info('Dry run completed. No alerts were sent.');
        } else {
            $this->info("Overdue invoice check completed. {$totalAlerts} alert(s) dispatched.");
        }

        return Command::SUCCESS;
    }
}
