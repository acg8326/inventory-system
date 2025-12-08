<?php
require_once 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== Testing Sales Summary API Logic ===\n";

// Simulate the exact same call that the frontend makes
$orgId = 7;
$days = 30;
$startDate = now()->subDays($days)->startOfDay();

echo "Parameters:\n";
echo "  Org ID: $orgId\n";
echo "  Days: $days\n";
echo "  Start Date: {$startDate->format('Y-m-d H:i:s')}\n";
echo "  Current Date: " . now()->format('Y-m-d H:i:s') . "\n";

// This is the exact query from ReportsController::salesSummary
$salesData = DB::table('invoices')
    ->selectRaw('DATE(created_at) as d, SUM(grand_total) as total, COUNT(*) as invoice_count')
    ->where('org_id', $orgId)
    ->where('status', 'final')
    ->where('created_at', '>=', $startDate)
    ->groupBy('d')
    ->orderBy('d', 'desc')
    ->get();

echo "\nQuery Results:\n";
if ($salesData->isEmpty()) {
    echo "  No results found!\n";
    
    // Debug: Check what finalized invoices exist
    $allFinal = DB::table('invoices')
        ->where('org_id', $orgId)
        ->where('status', 'final')
        ->get(['id', 'created_at', 'grand_total']);
        
    echo "\n  All finalized invoices for org $orgId:\n";
    foreach ($allFinal as $invoice) {
        $date = \Carbon\Carbon::parse($invoice->created_at);
        $isInRange = $date->gte($startDate);
        echo "    Invoice ID: {$invoice->id}\n";
        echo "    Date: {$invoice->created_at}\n";
        echo "    Total: ₱" . number_format($invoice->grand_total, 2) . "\n";
        echo "    In Range: " . ($isInRange ? 'YES' : 'NO') . "\n";
        echo "    Days Ago: " . $date->diffInDays(now()) . "\n\n";
    }
} else {
    foreach ($salesData as $row) {
        echo "  Date: {$row->d}\n";
        echo "  Total: ₱" . number_format($row->total, 2) . "\n";
        echo "  Invoice Count: {$row->invoice_count}\n\n";
    }
}

// Format as JSON like the API would return
echo "JSON Response (what frontend should receive):\n";
echo json_encode($salesData, JSON_PRETTY_PRINT);

echo "\n=== Test Complete ===\n";
?>