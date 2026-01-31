<?php
require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

$orgId = 1; // Adjust if needed

echo "=== DEBUG DASHBOARD STATS ===\n\n";

// Check inventory table name
echo "Checking table structure...\n";
$tables = DB::select("SHOW TABLES LIKE '%inventory%'");
print_r($tables);

// Get all inventory items
echo "\n=== ALL INVENTORY ITEMS ===\n";
$allInventory = DB::table('inventory')->where('org_id', $orgId)->get();
foreach ($allInventory as $item) {
    echo "- {$item->name}: qty={$item->qty_on_hand}, reorder={$item->reorder_level}";
    if ($item->qty_on_hand <= $item->reorder_level && $item->qty_on_hand > 0) {
        echo " [LOW STOCK]";
    }
    echo "\n";
}

// Low stock count
echo "\n=== LOW STOCK COUNT ===\n";
$lowStock = DB::table('inventory')
    ->where('org_id', $orgId)
    ->whereColumn('qty_on_hand', '<=', 'reorder_level')
    ->count();
echo "Low Stock (including out of stock): $lowStock\n";

// Check invoices
echo "\n=== ALL INVOICES ===\n";
$allInvoices = DB::table('invoices')->where('org_id', $orgId)->get();
foreach ($allInvoices as $inv) {
    echo "- Invoice #{$inv->id}: status={$inv->status}, due_date={$inv->due_date}, total={$inv->grand_total}\n";
    if ($inv->status === 'final' && $inv->due_date && $inv->due_date < date('Y-m-d')) {
        echo "  [OVERDUE]\n";
    }
}

// Overdue count
echo "\n=== OVERDUE INVOICES COUNT ===\n";
$today = date('Y-m-d');
echo "Today's date: $today\n";

$overdueInvoices = DB::table('invoices')
    ->where('org_id', $orgId)
    ->where('status', 'final')
    ->whereNotNull('due_date')
    ->where('due_date', '<', $today)
    ->count();
echo "Overdue Invoices: $overdueInvoices\n";

// Top clients
echo "\n=== TOP CLIENTS ===\n";
$topClients = DB::table('clients')
    ->leftJoin('invoices', function ($join) use ($orgId) {
        $join->on('clients.id', '=', 'invoices.client_id')
            ->where('invoices.org_id', '=', $orgId)
            ->where('invoices.status', '=', 'final');
    })
    ->select(
        'clients.id',
        'clients.name',
        DB::raw('COALESCE(SUM(invoices.grand_total), 0) as total_revenue')
    )
    ->where('clients.org_id', $orgId)
    ->groupBy('clients.id', 'clients.name')
    ->having('total_revenue', '>', 0)
    ->orderBy('total_revenue', 'desc')
    ->limit(3)
    ->get();

foreach ($topClients as $client) {
    echo "- {$client->name}: PHP {$client->total_revenue}\n";
}

echo "\n=== DONE ===\n";
