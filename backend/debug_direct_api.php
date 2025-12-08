<?php
require_once 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== Direct API Test ===\n";

// Test 1: Check if we have users who can log in
echo "\n--- Available Users ---\n";
$users = DB::table('users')->get(['id', 'name', 'email', 'org_id']);
foreach ($users as $user) {
    echo "User: {$user->name} ({$user->email}) - Org ID: {$user->org_id}\n";
}

// Test 2: Simulate the reports API call for org 7
echo "\n--- Simulating Reports API for Org 7 ---\n";
$orgId = 7;
$days = 30;
$startDate = now()->subDays($days)->startOfDay();

// Sales Summary
$salesData = DB::table('invoices')
    ->selectRaw('DATE(created_at) as d, SUM(grand_total) as total, COUNT(*) as invoice_count')
    ->where('org_id', $orgId)
    ->where('status', 'final')
    ->where('created_at', '>=', $startDate)
    ->groupBy('d')
    ->orderBy('d', 'desc')
    ->get();

echo "Sales Summary Query Results:\n";
foreach ($salesData as $row) {
    echo "  Date: {$row->d}, Total: ₱" . number_format($row->total, 2) . ", Count: {$row->invoice_count}\n";
}

if ($salesData->isEmpty()) {
    echo "  No sales data found for org $orgId in last $days days\n";
    
    // Check if there are ANY finalized invoices for this org
    $anyFinal = DB::table('invoices')
        ->where('org_id', $orgId)
        ->where('status', 'final')
        ->get(['id', 'created_at', 'grand_total']);
        
    echo "  All finalized invoices for org $orgId:\n";
    foreach ($anyFinal as $invoice) {
        echo "    Invoice ID: {$invoice->id}, Date: {$invoice->created_at}, Total: ₱" . number_format($invoice->grand_total, 2) . "\n";
    }
}

// Test 3: Inventory Status
$inventoryData = DB::table('inventory')
    ->select('id', 'name', 'qty_on_hand', 'reorder_level')
    ->where('org_id', $orgId)
    ->orderBy('name')
    ->get();

echo "\nInventory Status Query Results:\n";
foreach ($inventoryData as $item) {
    echo "  {$item->name}: {$item->qty_on_hand} (reorder at {$item->reorder_level})\n";
}

if ($inventoryData->isEmpty()) {
    echo "  No inventory data found for org $orgId\n";
}

echo "\n=== Test Complete ===\n";
?>