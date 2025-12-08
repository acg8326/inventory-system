<?php
require_once 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== Testing Reports API Logic ===\n";

// Test for each organization
$orgs = [1, 2, 3, 4, 5, 7, 8];

foreach ($orgs as $orgId) {
    echo "\n--- Testing Org ID: $orgId ---\n";
    
    // Sales Summary Logic (from ReportsController)
    $startDate = now()->subDays(30)->startOfDay();
    $endDate = now()->endOfDay();
    
    echo "Date range: {$startDate->format('Y-m-d')} to {$endDate->format('Y-m-d')}\n";
    
    $invoices = DB::table('invoices')
        ->where('org_id', $orgId)
        ->where('status', 'final')
        ->whereBetween('created_at', [$startDate, $endDate])
        ->get(['grand_total', 'created_at']);
    
    $totalSales = $invoices->sum('grand_total');
    $invoiceCount = $invoices->count();
    
    echo "Found invoices: $invoiceCount\n";
    echo "Total sales: ₱" . number_format($totalSales, 2) . "\n";
    
    if ($invoiceCount > 0) {
        echo "Invoice details:\n";
        foreach ($invoices as $invoice) {
            echo "  - ₱" . number_format($invoice->grand_total, 2) . " on " . $invoice->created_at . "\n";
        }
    }
}

echo "\n=== Raw Invoice Data (All Final Invoices) ===\n";
$allFinalInvoices = DB::table('invoices')
    ->where('status', 'final')
    ->get(['id', 'org_id', 'grand_total', 'created_at', 'status']);

foreach ($allFinalInvoices as $invoice) {
    echo "Invoice ID: {$invoice->id}, Org: {$invoice->org_id}, Total: ₱" . number_format($invoice->grand_total, 2) . ", Date: {$invoice->created_at}, Status: {$invoice->status}\n";
}
?>