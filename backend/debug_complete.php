<?php
require_once 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== Organizations and Their Invoices ===\n";

$orgs = DB::table('orgs')->get();
foreach ($orgs as $org) {
    $invoiceCount = DB::table('invoices')->where('org_id', $org->id)->count();
    $finalizedCount = DB::table('invoices')->where('org_id', $org->id)->where('status', 'final')->count();
    echo "Org ID: {$org->id}, Name: {$org->name}, Total Invoices: {$invoiceCount}, Finalized: {$finalizedCount}\n";
}

echo "\n=== User-Organization Summary ===\n";
$users = DB::table('users')
    ->join('orgs', 'users.org_id', '=', 'orgs.id')
    ->select('users.name as user_name', 'users.email', 'orgs.name as org_name', 'orgs.id as org_id')
    ->get();

foreach ($users as $user) {
    echo "User: {$user->user_name} ({$user->email}) -> Organization: {$user->org_name} (ID: {$user->org_id})\n";
}
?>