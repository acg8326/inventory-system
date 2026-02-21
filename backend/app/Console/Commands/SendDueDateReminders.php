<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Mail\DueDateReminderMail;
use App\Models\Org;
use App\Services\PlanService;
use Carbon\Carbon;

/**
 * Send Due Date Reminder Emails
 * 
 * Checks all organizations with due date reminders enabled and sends
 * notifications for invoices that are due soon or overdue.
 * 
 * @package App\Console\Commands
 */
class SendDueDateReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'alerts:due-date 
                            {--org= : Specific organization ID to check}
                            {--days=3 : Days before due date to send reminder}
                            {--include-overdue : Also send reminders for overdue invoices}
                            {--dry-run : Show what would be sent without actually sending}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send due date reminder emails for upcoming and overdue invoices';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $planService = app(PlanService::class);
        $dryRun = $this->option('dry-run');
        $specificOrg = $this->option('org');
        $daysBeforeDue = (int) $this->option('days');
        $includeOverdue = $this->option('include-overdue');

        $this->info('Checking for invoice due date reminders...');

        // Get organizations with due date reminders enabled (Growth tier only)
        $query = DB::table('orgs')
            ->join('org_settings', 'orgs.id', '=', 'org_settings.org_id')
            ->select('orgs.id', 'orgs.name', 'orgs.plan', 'org_settings.due_date_reminders_enabled')
            ->where('org_settings.due_date_reminders_enabled', true)
            ->where('orgs.plan', 'growth');

        if ($specificOrg) {
            $query->where('orgs.id', $specificOrg);
        }

        $orgs = $query->get();

        if ($orgs->isEmpty()) {
            $this->info('No organizations with due date reminders enabled.');
            return Command::SUCCESS;
        }

        $totalRemindersSent = 0;
        $today = Carbon::today();
        $reminderDate = Carbon::today()->addDays($daysBeforeDue);

        foreach ($orgs as $org) {
            // Verify the organization has the feature
            if (!$planService->orgCanAccessFeature($org->id, 'email_alerts')) {
                $this->warn("Org {$org->name} (ID: {$org->id}) - Email alerts not available on current plan.");
                continue;
            }

            // Get org settings for email/phone display
            $orgSettings = DB::table('org_settings')
                ->where('org_id', $org->id)
                ->first();

            $orgData = [
                'id' => $org->id,
                'name' => $org->name,
                'email' => $orgSettings->business_email ?? null,
                'phone' => $orgSettings->business_phone ?? null,
                'currency' => $orgSettings->currency ?? 'PHP',
            ];

            // Build query for invoices needing reminders
            $invoiceQuery = DB::table('invoices')
                ->join('clients', 'invoices.client_id', '=', 'clients.id')
                ->select(
                    'invoices.id',
                    'invoices.invoice_number',
                    'invoices.grand_total',
                    'invoices.due_date',
                    'invoices.status',
                    'clients.name as client_name',
                    'clients.email as client_email'
                )
                ->where('invoices.org_id', $org->id)
                ->where('invoices.status', 'final')
                ->whereNotNull('invoices.due_date')
                ->whereNotNull('clients.email');

            // Get upcoming invoices (due within X days)
            $upcomingInvoices = (clone $invoiceQuery)
                ->whereDate('invoices.due_date', '=', $reminderDate)
                ->get();

            // Get overdue invoices if requested
            $overdueInvoices = collect();
            if ($includeOverdue) {
                $overdueInvoices = (clone $invoiceQuery)
                    ->whereDate('invoices.due_date', '<', $today)
                    ->get();
            }

            $allInvoices = $upcomingInvoices->concat($overdueInvoices);

            if ($allInvoices->isEmpty()) {
                $this->line("Org {$org->name} (ID: {$org->id}) - No invoices needing reminders.");
                continue;
            }

            $this->info("Org {$org->name} (ID: {$org->id}) - Found " . $allInvoices->count() . " invoice(s) needing reminders.");

            foreach ($allInvoices as $invoice) {
                $dueDate = Carbon::parse($invoice->due_date);
                $isOverdue = $dueDate->lt($today);
                $daysRemaining = $isOverdue 
                    ? $today->diffInDays($dueDate) 
                    : $dueDate->diffInDays($today);
                $reminderType = $isOverdue ? 'overdue' : 'upcoming';

                $invoiceData = [
                    'id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'grand_total' => $invoice->grand_total,
                    'due_date' => $invoice->due_date,
                    'client_name' => $invoice->client_name,
                ];

                if ($dryRun) {
                    $this->line("  [DRY RUN] Would send {$reminderType} reminder to: {$invoice->client_email} for Invoice #{$invoice->invoice_number}");
                } else {
                    try {
                        Mail::to($invoice->client_email)->queue(
                            new DueDateReminderMail($invoiceData, $orgData, $reminderType, $daysRemaining)
                        );
                        $this->line("  Queued {$reminderType} reminder for: {$invoice->client_email} (Invoice #{$invoice->invoice_number})");
                        $totalRemindersSent++;
                    } catch (\Exception $e) {
                        $this->error("  Failed to send to {$invoice->client_email}: " . $e->getMessage());
                    }
                }
            }
        }

        $this->newLine();
        if ($dryRun) {
            $this->info('Dry run completed. No emails were actually sent.');
        } else {
            $this->info("Due date reminder check completed. {$totalRemindersSent} email(s) queued.");
        }

        return Command::SUCCESS;
    }
}
